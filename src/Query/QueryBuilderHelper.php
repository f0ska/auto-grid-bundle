<?php
/*
 * This file is part of the F0ska/AutoGrid package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridBundle\Query;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Definition\EntityIdentifier;

/**
 * Field paths, aliases and parameters for the query builder of a grid, of a filter condition or of a search service.
 */
final class QueryBuilderHelper
{
    private const string ESCAPE_CHARACTER = '!';

    public function __construct(private readonly BuilderRegistry $registry)
    {
    }

    /**
     * Returns the DQL path of a field such as "title", "author.email" or "author:email" and joins its associations.
     *
     * An association is joined once. A to-one association never changes the number of records; a to-many association
     * makes the condition or search a subquery and its fields unusable in an order.
     */
    public function resolvePath(QueryBuilder $builder, string $field): string
    {
        $metadata = $this->registry->getMetadata($builder);
        $name = str_replace(':', '.', $field);
        $path = '';

        // The name of a field of an embedded object contains a dot itself.
        while (str_contains($name, '.') && !$metadata->hasField($name)) {
            [$association, $rest] = explode('.', $name, 2);
            if (!$metadata->hasAssociation($association)) {
                break;
            }
            $path = ltrim($path . '.' . $association, '.');
            $metadata = $this->registry->getMetadata($builder, $path);
            $name = $rest;
        }

        return ($path === '' ? $builder->getRootAliases()[0] : $this->registry->join($builder, $path)) . '.' . $name;
    }

    /**
     * Returns a path that can be compared with identifiers: for a to-many association or the inverse side of a
     * to-one association the identifier of the joined entity, otherwise the given path.
     *
     * @param string $path DQL path, as resolvePath() returns it.
     */
    public function resolveIdentifierPath(QueryBuilder $builder, string $path): string
    {
        [$alias, $name] = explode('.', $path, 2) + [1 => ''];
        $parent = $alias === $builder->getRootAliases()[0]
            ? ''
            : array_search($alias, $this->registry->getState($builder)->joins, true);
        if ($parent === false) {
            return $path;
        }
        $metadata = $this->registry->getMetadata($builder, $parent);
        if (
            !$metadata->hasAssociation($name)
            || (!$metadata->isCollectionValuedAssociation($name) && !$metadata->isAssociationInverseSide($name))
        ) {
            return $path;
        }
        $association = ltrim($parent . '.' . $name, '.');
        $target = EntityIdentifier::create(
            $this->registry->getMetadata($builder, $association),
            $builder->getEntityManager()
        );

        return $target === null ? $path : $this->registry->join($builder, $association) . '.' . $target->property;
    }

    /**
     * Returns an alias that is unique in the whole query.
     */
    public function createAlias(QueryBuilder $builder): string
    {
        return $this->registry->getState($builder)->names->next();
    }

    /**
     * Sets a parameter whose name is unique in the whole query.
     *
     * @param mixed $type Type as in QueryBuilder::setParameter().
     *
     * @return string Placeholder to use in DQL.
     */
    public function bind(QueryBuilder $builder, mixed $value, mixed $type = null): string
    {
        $name = $this->createAlias($builder);
        $builder->setParameter($name, $value, $type);

        return ':' . $name;
    }

    /**
     * Sets a parameter to compare with a path; values for an identifier or an association get its type.
     *
     * @param mixed $value One value or a list; for an identifier or an association entities, values of the PHP type or
     *     their string forms, as a request has them.
     * @param bool $isValue Whether a text is a value of the PHP type and not a string form.
     *
     * @return string Placeholder to use in DQL; for a list to use inside IN ().
     */
    public function bindFor(QueryBuilder $builder, string $path, mixed $value, bool $isValue = false): string
    {
        $identifier = $this->findIdentifier($builder, $path);
        if ($identifier === null) {
            return $this->bind($builder, $value);
        }

        $entityManager = $builder->getEntityManager();
        $normalize = static fn(mixed $item): mixed => $identifier->normalize($item, $entityManager, $isValue);

        return $identifier->bind(
            $builder,
            $this->createAlias($builder),
            is_array($value) ? array_map($normalize, array_values($value)) : $normalize($value)
        );
    }

    /**
     * Returns a condition that finds a text literally, so "%" and "_" of the user are no wildcards.
     */
    public function like(QueryBuilder $builder, string $path, string $text, bool $fromStart = false): string
    {
        $pattern = $builder->getEntityManager()
            ->getConnection()
            ->getDatabasePlatform()
            ->escapeStringForLike($text, self::ESCAPE_CHARACTER);

        return sprintf(
            "%s LIKE %s ESCAPE '%s'",
            $path,
            $this->bind($builder, ($fromStart ? '' : '%') . $pattern . '%'),
            self::ESCAPE_CHARACTER
        );
    }

    /**
     * Finds the identifier with whose values a path is compared.
     */
    private function findIdentifier(QueryBuilder $builder, string $path): ?EntityIdentifier
    {
        [$alias, $name] = explode('.', $path, 2) + [1 => ''];
        $metadata = $this->findMetadata($builder, $alias);
        $entityManager = $builder->getEntityManager();

        return match (true) {
            $metadata === null => null,
            $metadata->hasAssociation($name) => EntityIdentifier::create(
                $entityManager->getClassMetadata($metadata->getAssociationTargetClass($name)),
                $entityManager
            ),
            $metadata->isIdentifier($name) => EntityIdentifier::create($metadata, $entityManager),
            default => null,
        };
    }

    private function findMetadata(QueryBuilder $builder, string $alias): ?ClassMetadata
    {
        if ($alias === $builder->getRootAliases()[0]) {
            return $this->registry->getMetadata($builder);
        }
        $entityManager = $builder->getEntityManager();

        /** @var Join $join */
        foreach (array_merge(...array_values($builder->getDQLPart('join'))) as $join) {
            if ($join->getAlias() !== $alias) {
                continue;
            }
            if (!str_contains($join->getJoin(), '.')) {
                return $entityManager->getClassMetadata($join->getJoin());
            }
            [$parent, $association] = explode('.', $join->getJoin(), 2);
            $metadata = $this->findMetadata($builder, $parent);

            return $metadata?->hasAssociation($association)
                ? $entityManager->getClassMetadata($metadata->getAssociationTargetClass($association))
                : null;
        }

        return null;
    }
}
