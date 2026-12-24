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
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use WeakMap;

/**
 * Creates query builders whose generated names are unique in a common query, keeps their state and joins associations.
 *
 * @internal
 */
final class BuilderRegistry
{
    /** @var WeakMap<QueryBuilder, BuilderState> */
    private WeakMap $states;

    public function __construct()
    {
        $this->states = new WeakMap();
    }

    public function register(QueryBuilder $builder, BuilderState $state): void
    {
        $this->states[$builder] = $state;
    }

    public function getState(QueryBuilder $builder): BuilderState
    {
        // Extension code may pass a builder of its own or a copy of a grid query.
        return $this->states[$builder] ??= new BuilderState(new NameSequence($this->findLastNumber($builder)));
    }

    /**
     * Creates a builder for one call, whose parts can be moved into the given builder.
     */
    public function createForCall(QueryBuilder $outer): QueryBuilder
    {
        $state = $this->getState($outer);

        return $this->create($outer, $outer->getRootAliases()[0], new BuilderState($state->names, $state->aliases));
    }

    /**
     * Creates a builder for a subquery of the given builder.
     */
    public function createForSubquery(QueryBuilder $outer): QueryBuilder
    {
        $names = $this->getState($outer)->names;

        return $this->create($outer, $names->next(), new BuilderState($names));
    }

    /**
     * Returns the alias of an association, which is joined once with a LEFT JOIN.
     */
    public function join(QueryBuilder $builder, string $path): string
    {
        $state = $this->getState($builder);
        if (isset($state->joins[$path])) {
            return $state->joins[$path];
        }

        $names = explode('.', $path);
        $association = array_pop($names);
        $parent = implode('.', $names);
        $parentAlias = $parent === '' ? $builder->getRootAliases()[0] : $this->join($builder, $parent);
        $aliases = $state->aliases;
        $alias = $aliases[$path] ??= $state->names->next();
        $builder->leftJoin($parentAlias . '.' . $association, $alias);
        $state->joins[$path] = $alias;
        if (
            ($parent === '' || isset($state->toOneJoins[$parent]))
            && $this->getMetadata($builder, $parent)->isSingleValuedAssociation($association)
        ) {
            $state->toOneJoins[$path] = $alias;
        }

        return $alias;
    }

    /**
     * Returns the metadata of the entity to which an association path leads, of the root entity for an empty path.
     */
    public function getMetadata(QueryBuilder $builder, string $path = ''): ClassMetadata
    {
        $entityManager = $builder->getEntityManager();
        $metadata = $entityManager->getClassMetadata($builder->getRootEntities()[0]);
        foreach ($path === '' ? [] : explode('.', $path) as $association) {
            $metadata = $entityManager->getClassMetadata($metadata->getAssociationTargetClass($association));
        }

        return $metadata;
    }

    private function create(QueryBuilder $outer, string $alias, BuilderState $state): QueryBuilder
    {
        $builder = $outer->getEntityManager()
            ->createQueryBuilder()
            ->select($alias)
            ->from($outer->getRootEntities()[0], $alias);
        $this->register($builder, $state);

        return $builder;
    }

    private function findLastNumber(QueryBuilder $builder): int
    {
        $names = $builder->getParameters()->map(
            static fn(Parameter $parameter): string => (string) $parameter->getName()
        )->toArray();
        preg_match_all('/' . NameSequence::PREFIX . '(\d+)/', implode(' ', [$builder->getDQL(), ...$names]), $matches);

        return max([0, ...array_map(intval(...), $matches[1])]);
    }
}
