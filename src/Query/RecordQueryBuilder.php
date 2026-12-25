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

use ArrayObject;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Definition\EntityIdentifier;

/**
 * Query builder of Doctrine that resolves field paths and gives aliases and parameters unique names.
 *
 * Names are unique in the whole query: its copies and the builders of its filters and search count on.
 */
final class RecordQueryBuilder extends QueryBuilder
{
    /** Contains "_", which the documented alias of a grid query, a class name in camel case, never does. */
    private const string NAME_PREFIX = 'autogrid_';

    private const string ESCAPE_CHARACTER = '!';

    /** @var ArrayObject<int, string> Generated names, shared by all builders of one query. */
    private ArrayObject $names;

    /**
     * @var ArrayObject<string, string> Alias by joined path, such as "article.author"; shared by the builders whose
     *     parts become parts of the same query level.
     */
    private ArrayObject $aliases;

    /** @var array<string, string> Joined path by alias, of the joins of this class that never multiply the records. */
    private array $toOneJoins = [];

    /** @var list<self> Parts whose order precedes the order of the grid. */
    private array $orderedParts = [];

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct($entityManager);
        $this->names = new ArrayObject();
        $this->aliases = new ArrayObject();
    }

    /**
     * Returns a query that toIterable() accepts although a filter joins a to-many association inside its subquery.
     *
     * Without the hint Doctrine refuses each to-many join. It still refuses one whose entities are selected.
     */
    public function getQuery(): Query
    {
        return parent::getQuery()->setHint(SqlWalker::HINT_DISTINCT, true);
    }

    /**
     * Returns the DQL path of a field such as "title", "author.email" or "author:email" and joins its associations.
     *
     * An association is joined once. A to-one association never changes the number of records; a to-many association
     * makes the condition or search a subquery and its fields unusable in an order.
     */
    public function resolvePath(string $field): string
    {
        $name = str_replace(':', '.', $field);
        $alias = $this->getRootAliases()[0];
        $metadata = $this->getEntityManager()->getClassMetadata($this->getRootEntities()[0]);

        // The name of a field of an embedded object contains a dot itself.
        while (str_contains($name, '.') && !$metadata->hasField($name)) {
            [$association, $rest] = explode('.', $name, 2);
            if (!$metadata->hasAssociation($association)) {
                break;
            }
            $alias = $this->joinAssociation($alias, $association, $metadata);
            $metadata = $this->getTargetMetadata($metadata, $association);
            $name = $rest;
        }

        return $alias . '.' . $name;
    }

    /**
     * Returns a path that can be compared with identifiers: for a to-many association or the inverse side of a
     * to-one association the identifier of the joined entity, otherwise the given path.
     *
     * @param string $path DQL path, as resolvePath() returns it.
     */
    public function resolveIdentifierPath(string $path): string
    {
        [$alias, $name] = explode('.', $path, 2) + [1 => ''];
        $metadata = $this->findMetadata($alias);
        if (
            !$metadata?->hasAssociation($name)
            || (!$metadata->isCollectionValuedAssociation($name) && !$metadata->isAssociationInverseSide($name))
        ) {
            return $path;
        }
        $target = EntityIdentifier::create($this->getTargetMetadata($metadata, $name), $this->getEntityManager());

        return $target === null
            ? $path
            : $this->joinAssociation($alias, $name, $metadata) . '.' . $target->property;
    }

    /**
     * Loads a to-one association of the records together with them.
     *
     * @internal
     */
    public function fetchAssociation(string $name): void
    {
        $metadata = $this->getEntityManager()->getClassMetadata($this->getRootEntities()[0]);
        $this->addSelect($this->joinAssociation($this->getRootAliases()[0], $name, $metadata));
    }

    /**
     * Tells whether the query joins a to-one association of the records.
     *
     * @internal
     */
    public function isJoined(string $name): bool
    {
        return in_array($this->getRootAliases()[0] . '.' . $name, $this->toOneJoins, true);
    }

    /**
     * Returns an alias or a parameter name that is unique in the whole query.
     */
    public function createAlias(): string
    {
        return $this->names[] = self::NAME_PREFIX . (count($this->names) + 1);
    }

    /**
     * Sets a parameter with a unique name.
     *
     * @param mixed $value One value or a list.
     * @param string|null $path Path with which the value is compared. For an identifier or an association the values
     *     get its type; they are entities, values of the PHP type or their string forms, as a request has them.
     * @param bool $isValue Whether a text is a value of the PHP type and not a string form.
     *
     * @return string Placeholder to use in DQL, for a list inside IN ().
     */
    public function bind(mixed $value, ?string $path = null, bool $isValue = false): string
    {
        $name = $this->createAlias();
        $identifier = $path === null ? null : $this->findIdentifier($path);
        if ($identifier === null) {
            $this->setParameter($name, $value);

            return ':' . $name;
        }

        $normalize = fn(mixed $item): mixed => $identifier->normalize($item, $this->getEntityManager(), $isValue);

        return $identifier->bind(
            $this,
            $name,
            is_array($value) ? array_map($normalize, array_values($value)) : $normalize($value)
        );
    }

    /**
     * Returns a condition that finds a text literally, so "%" and "_" of the user are no wildcards.
     */
    public function like(string $path, string $text, bool $fromStart = false): string
    {
        $platform = $this->getEntityManager()->getConnection()->getDatabasePlatform();
        $pattern = $platform->escapeStringForLike($text, self::ESCAPE_CHARACTER) . '%';

        return sprintf(
            "%s LIKE %s ESCAPE '%s'",
            $path,
            $this->bind($fromStart ? $pattern : '%' . $pattern),
            self::ESCAPE_CHARACTER
        );
    }

    /**
     * Creates a builder over the same entity for one filter or search: with an alias of its own for a subquery,
     * otherwise with the alias of this builder, which can then adopt its parts.
     *
     * @internal
     */
    public function createPart(bool $isSubquery): self
    {
        $part = new self($this->getEntityManager());
        $part->names = $this->names;
        if (!$isSubquery) {
            $part->aliases = $this->aliases;
        }
        $alias = $isSubquery ? $this->createAlias() : $this->getRootAliases()[0];

        return $part->select($alias)->from($this->getRootEntities()[0], $alias);
    }

    /**
     * Creates a builder with everything that a builder of Doctrine has; it can contain the DQL of this builder.
     *
     * @internal
     */
    public function createCopy(QueryBuilder $source): self
    {
        $copy = new self($source->getEntityManager());
        $copy->names = $this->names;
        foreach (array_filter($source->getDQLParts()) as $name => $part) {
            match ($name) {
                'distinct' => $copy->distinct(),
                'join' => $copy->add($name, $part),
                default => array_map(
                    static fn(string|object $item): self => $copy->add($name, $item, is_array($part)),
                    is_array($part) ? $part : [$part]
                ),
            };
        }

        return $copy->setParameters(new ArrayCollection($source->getParameters()->toArray()));
    }

    /**
     * Adds the joins and parameters of a part that a condition or an order of it names.
     *
     * @internal
     */
    public function adopt(self $part, string $dql): void
    {
        if ($part->getRootAliases() === $this->getRootAliases()) {
            foreach (array_keys($part->toOneJoins) as $alias) {
                if (preg_match('/\b' . $alias . '\b/', $dql) === 1) {
                    $this->adoptJoin($part, $alias);
                }
            }
        }
        foreach ($part->getUsedParameters($dql) as $name => $parameter) {
            // The condition and the order of one part share their parameters.
            if ($this->getParameter($name) === null) {
                $this->getParameters()->add($parameter);
            }
        }
    }

    /**
     * Keeps the order of a part for addPartOrders(), so records can be counted without it.
     *
     * @internal
     */
    public function keepOrder(self $part): void
    {
        $this->orderedParts[] = $part;
    }

    /**
     * @internal
     */
    public function addPartOrders(): void
    {
        foreach ($this->orderedParts as $part) {
            $order = implode(', ', $part->getDQLPart('orderBy'));
            $this->adopt($part, $order);
            $this->add('orderBy', $order, true);
        }
    }

    /**
     * Returns the aliases that could multiply or drop records: all but the root and to-one joins of this class.
     *
     * @return list<string>
     *
     * @internal
     */
    public function getOtherAliases(): array
    {
        return array_values(
            array_diff($this->getAllAliases(), $this->getRootAliases(), array_keys($this->toOneJoins))
        );
    }

    /**
     * @return array<array-key, Parameter> Parameters that the DQL names, by name.
     *
     * @internal
     */
    public function getUsedParameters(string $dql): array
    {
        $dql = self::removeLiterals($dql);
        $parameters = [];
        foreach ($this->getParameters() as $parameter) {
            if (preg_match('/[:?]' . preg_quote((string) $parameter->getName(), '/') . '(?!\w)/', $dql) === 1) {
                $parameters[$parameter->getName()] = $parameter;
            }
        }

        return $parameters;
    }

    /**
     * @internal
     */
    public static function removeLiterals(string $dql): string
    {
        return (string) preg_replace("/'(?:[^']|'')*'/", "''", $dql);
    }

    /**
     * Joins an association once with a LEFT JOIN and returns its alias.
     */
    private function joinAssociation(string $parent, string $association, ClassMetadata $metadata): string
    {
        $path = $parent . '.' . $association;
        $alias = $this->aliases[$path] ??= $this->createAlias();
        if (!in_array($alias, $this->getAllAliases(), true)) {
            $this->leftJoin($path, $alias);
            $isToOne = $metadata->isSingleValuedAssociation($association);
            if ($isToOne && !in_array($parent, $this->getOtherAliases(), true)) {
                $this->toOneJoins[$alias] = $path;
            }
        }

        return $alias;
    }

    private function adoptJoin(self $part, string $alias): void
    {
        if (isset($this->toOneJoins[$alias])) {
            return;
        }
        $path = $part->toOneJoins[$alias];
        $parent = (string) strstr($path, '.', true);
        if (isset($part->toOneJoins[$parent])) {
            $this->adoptJoin($part, $parent);
        }
        $this->leftJoin($path, $alias);
        $this->toOneJoins[$alias] = $path;
    }

    /**
     * Finds the identifier with whose values a path is compared.
     */
    private function findIdentifier(string $path): ?EntityIdentifier
    {
        [$alias, $name] = explode('.', $path, 2) + [1 => ''];
        $metadata = $this->findMetadata($alias);

        return match (true) {
            $metadata === null => null,
            $metadata->hasAssociation($name) => EntityIdentifier::create(
                $this->getTargetMetadata($metadata, $name),
                $this->getEntityManager()
            ),
            $metadata->isIdentifier($name) => EntityIdentifier::create($metadata, $this->getEntityManager()),
            default => null,
        };
    }

    private function findMetadata(string $alias): ?ClassMetadata
    {
        if ($alias === $this->getRootAliases()[0]) {
            return $this->getEntityManager()->getClassMetadata($this->getRootEntities()[0]);
        }

        /** @var Join $join */
        foreach (array_merge(...array_values($this->getDQLPart('join'))) as $join) {
            if ($join->getAlias() !== $alias) {
                continue;
            }
            if (!str_contains($join->getJoin(), '.')) {
                return $this->getEntityManager()->getClassMetadata($join->getJoin());
            }
            [$parent, $association] = explode('.', $join->getJoin(), 2);
            $metadata = $this->findMetadata($parent);

            return $metadata?->hasAssociation($association)
                ? $this->getTargetMetadata($metadata, $association)
                : null;
        }

        return null;
    }

    private function getTargetMetadata(ClassMetadata $metadata, string $association): ClassMetadata
    {
        return $this->getEntityManager()->getClassMetadata($metadata->getAssociationTargetClass($association));
    }
}
