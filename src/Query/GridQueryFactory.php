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

use Closure;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Filter\FilterConditionInterface;
use F0ska\AutoGridBundle\Query\Search\DefaultSearch;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

use function Symfony\Component\String\u;

/**
 * Creates the queries on the records of a grid.
 *
 * The root alias is the class name of the entity in camel case.
 */
final class GridQueryFactory
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[AutowireLocator('autogrid.filter_condition', indexAttribute: 'key')]
        private readonly ContainerInterface $conditions,
        #[AutowireLocator('autogrid.search_service', indexAttribute: 'key')]
        private readonly ContainerInterface $searchServices,
        private readonly GridAccess $access,
        private readonly QueryBuilderHelper $helper,
        private readonly BuilderRegistry $registry,
        private readonly RestrictionBuilder $restrictions,
        private readonly VirtualFields $virtualFields
    ) {
    }

    /**
     * Selects all records of the scope of the grid.
     */
    public function createScopeBuilder(GridContext $grid): QueryBuilder
    {
        $builder = $this->createRootBuilder($grid);
        $this->restrictions->apply($builder, $this->buildContext($builder, $grid));

        return $builder;
    }

    /**
     * Selects the records that the grid shows on all its pages, with its filter, search and order.
     *
     * The query returns only the entities; use addSelect() to add values, because the order may need a hidden select.
     */
    public function createBuilder(GridContext $grid): QueryBuilder
    {
        $builder = $this->createRootBuilder($grid);
        $this->applyOrder($builder, $grid, $this->restrict($builder, $grid), true);

        return $builder;
    }

    /**
     * @internal
     */
    public function createList(GridContext $grid): RecordList
    {
        $builder = $this->createRootBuilder($grid);
        $orders = $this->restrict($builder, $grid);
        $state = $this->registry->getState($builder);

        return new RecordList($builder, function (QueryBuilder $page) use ($grid, $orders, $state): array {
            $this->registry->register($page, clone $state);
            $this->virtualFields->select($page, $grid);
            $this->applyOrder($page, $grid, $orders, false);

            return $this->virtualFields->execute($page, $grid);
        });
    }

    /**
     * Creates a query with the query expression of the controller, which can name only the root alias.
     */
    private function createRootBuilder(GridContext $grid): QueryBuilder
    {
        $entityClass = $grid->definition->entityClass;
        $alias = u($entityClass)->afterLast('\\')->camel()->toString();
        $builder = $this->entityManager->createQueryBuilder()->select($alias)->from($entityClass, $alias);
        $this->registry->register($builder, new BuilderState(new NameSequence()));
        if ($grid->scope->expression !== null) {
            $builder->andWhere('(' . $grid->scope->expression . ')');
            // The builder changes the parameters that it holds.
            $builder->setParameters(new ArrayCollection(array_map(
                static fn(Parameter $parameter): Parameter => clone $parameter,
                $grid->scope->parameters
            )));
        }

        return $builder;
    }

    /**
     * Applies the context together with the filter and the search of the state, whose fields were checked when the
     * request was read.
     *
     * @return list<DqlFragment> Orders that precede the order of the grid.
     */
    private function restrict(QueryBuilder $builder, GridContext $grid): array
    {
        return $this->restrictions->apply($builder, [
            ...$this->buildContext($builder, $grid),
            ...$this->buildFilters($grid),
            ...$this->buildSearch($grid),
        ]);
    }

    /**
     * @return list<list<Closure(QueryBuilder): ?string>>
     */
    private function buildContext(QueryBuilder $builder, GridContext $grid): array
    {
        $restrictions = $toMany = [];
        foreach ($grid->scope->context as $field => $value) {
            $probe = $this->registry->createForCall($builder);
            $this->resolveComparable($probe, $field);
            $state = $this->registry->getState($probe);
            if ($state->joins === $state->toOneJoins) {
                $restrictions[] = [fn(QueryBuilder $builder): string => $this->compare($builder, $field, $value)];
            } else {
                $toMany[$field] = $value;
            }
        }
        if ($toMany !== []) {
            // One call joins an association once, so one associated record must meet all entries.
            $restrictions[] = [fn(QueryBuilder $builder): string => implode(' AND ', array_map(
                fn(string $field): string => $this->compare($builder, $field, $toMany[$field]),
                array_keys($toMany)
            ))];
        }

        return $restrictions;
    }

    private function compare(QueryBuilder $builder, string $field, mixed $value): string
    {
        $path = $this->resolveComparable($builder, $field);

        return sprintf('%s = %s', $path, $this->helper->bindFor($builder, $path, $value, true));
    }

    private function resolveComparable(QueryBuilder $builder, string $field): string
    {
        return $this->helper->resolveIdentifierPath($builder, $this->helper->resolvePath($builder, $field));
    }

    /**
     * @return list<list<Closure(QueryBuilder): ?string>>
     */
    private function buildFilters(GridContext $grid): array
    {
        $restrictions = [];
        $filters = $grid->state->get('filter', []);
        foreach ($filters === [] ? [] : $grid->fields as $name => $field) {
            $value = $filters[$name] ?? null;
            if ($value === null || $field->filter === null) {
                continue;
            }
            /** @var FilterConditionInterface $condition */
            $condition = $this->conditions->get($field->filter->condition);
            $names = [$field->name, ...array_filter(
                $field->filter->additionalFields,
                fn(string $additional): bool => $this->access->isComparable($grid, $grid->fields[$additional])
            )];
            $restrictions[] = array_map(
                fn(string $name): Closure => $this->createFilterCall($condition, $name, $field, $value, $grid),
                $names
            );
        }

        return $restrictions;
    }

    /**
     * @return list<list<Closure(QueryBuilder): ?string>>
     */
    private function buildSearch(GridContext $grid): array
    {
        $search = $grid->definition->search;
        $value = $grid->state->get('search');
        if ($search === null || $value === null) {
            return [];
        }

        /** @var SearchInterface $service */
        $service = $this->searchServices->get($search->service ?? DefaultSearch::class);
        $fields = $value['fields'] ?? $this->access->getSearchFields($grid);

        return [[static function (QueryBuilder $builder) use ($service, $value, $fields, $grid): string {
            $service->apply($builder, $value['term'], $fields, $grid);

            return (string) $builder->getDQLPart('where');
        }]];
    }

    /**
     * @return Closure(QueryBuilder): ?string
     */
    private function createFilterCall(
        FilterConditionInterface $condition,
        string $name,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): Closure {
        return function (QueryBuilder $builder) use ($condition, $name, $field, $value, $grid): ?string {
            $path = $this->helper->resolvePath($builder, $name);
            $expression = $condition->buildExpression($builder, $path, $field, $value, $grid);
            if ($expression === null) {
                return null;
            }
            $where = (string) $builder->getDQLPart('where');

            return $where === '' ? (string) $expression : sprintf('(%s) AND (%s)', $where, $expression);
        };
    }

    /**
     * @param list<DqlFragment> $orders Orders that precede the order of the grid.
     * @param bool $selectsHidden Whether virtual fields are selected only for the order.
     */
    private function applyOrder(QueryBuilder $builder, GridContext $grid, array $orders, bool $selectsHidden): void
    {
        foreach ($orders as $order) {
            $this->restrictions->applyOrder($builder, $order);
        }

        foreach (array_filter($grid->state->get('order', $grid->definition->defaultOrder)) as $name => $direction) {
            $alias = $this->virtualFields->findAlias($grid, $name);
            if ($alias !== null && $selectsHidden) {
                $this->virtualFields->selectHidden($builder, $grid->fields[$name]);
            }
            $builder->addOrderBy($alias ?? $this->resolveComparable($builder, $name), $direction);
        }
    }
}
