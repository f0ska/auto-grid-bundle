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
use F0ska\AutoGridBundle\Access\GridAccess;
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
        private readonly RestrictionBuilder $restrictions,
        private readonly VirtualFields $virtualFields,
        private readonly AssociationLoader $associations
    ) {
    }

    /**
     * Selects all records of the scope of the grid.
     */
    public function createScopeBuilder(GridContext $grid): RecordQueryBuilder
    {
        $builder = $this->createRootBuilder($grid);
        $this->restrictions->apply($builder, $this->buildContext($grid));

        return $builder;
    }

    /**
     * Selects the records that the grid shows on all its pages, with its filter, search and order.
     *
     * The query returns only the entities; use addSelect() to add values, because the order may need a hidden select.
     */
    public function createBuilder(GridContext $grid): RecordQueryBuilder
    {
        $builder = $this->createUnorderedBuilder($grid);
        $this->applyOrder($builder, $grid, true);

        return $builder;
    }

    /**
     * Selects the records that the grid shows on all its pages, for count() and loadPage().
     *
     * @internal
     */
    public function createUnorderedBuilder(GridContext $grid): RecordQueryBuilder
    {
        $builder = $this->createRootBuilder($grid);
        // The fields of the filter and the search were checked when the request was read.
        $this->restrictions->apply($builder, [
            ...$this->buildContext($grid),
            ...$this->buildFilters($grid),
            ...$this->buildSearch($grid),
        ]);

        return $builder;
    }

    /**
     * @internal
     */
    public function count(RecordQueryBuilder $builder): int
    {
        // No join of the query multiplies its records.
        return (int) (clone $builder)->select('COUNT(1)')->getQuery()->getSingleScalarResult();
    }

    /**
     * @return list<object>
     *
     * @internal
     */
    public function loadPage(RecordQueryBuilder $builder, GridContext $grid, int $page, int $limit): array
    {
        $builder = (clone $builder)->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
        $this->virtualFields->select($builder, $grid);
        $this->applyOrder($builder, $grid, false);
        $this->associations->join($builder, $grid);

        $records = $this->virtualFields->execute($builder, $grid);
        $this->associations->load($records, $builder, $grid);

        return $records;
    }

    /**
     * Creates a query with the query expression of the controller, which can name only the root alias.
     */
    private function createRootBuilder(GridContext $grid): RecordQueryBuilder
    {
        $entityClass = $grid->definition->entityClass;
        $alias = u($entityClass)->afterLast('\\')->camel()->toString();
        $builder = (new RecordQueryBuilder($this->entityManager))->select($alias)->from($entityClass, $alias);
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
     * @return list<list<Closure(RecordQueryBuilder): mixed>>
     */
    private function buildContext(GridContext $grid): array
    {
        $context = $grid->scope->context;
        if ($context === []) {
            return [];
        }

        // One call joins an association once, so one associated record must meet all entries on it.
        return [[static fn(RecordQueryBuilder $builder): string => implode(' AND ', array_map(
            static function (string $field, mixed $value) use ($builder): string {
                $path = $builder->resolveIdentifierPath($builder->resolvePath($field));

                return sprintf('%s = %s', $path, $builder->bind($value, $path, true));
            },
            array_keys($context),
            $context
        ))]];
    }

    /**
     * @return list<list<Closure(RecordQueryBuilder): mixed>>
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
                static fn(string $name): Closure => static fn(RecordQueryBuilder $builder): mixed => $condition
                    ->buildExpression($builder, $builder->resolvePath($name), $field, $value, $grid),
                $names
            );
        }

        return $restrictions;
    }

    /**
     * @return list<list<Closure(RecordQueryBuilder): mixed>>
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

        return [[static function (RecordQueryBuilder $builder) use ($service, $value, $fields, $grid): string {
            $service->apply($builder, $value['term'], $fields, $grid);

            return '';
        }]];
    }

    /**
     * @param bool $selectsHidden Whether virtual fields are selected only for the order.
     */
    private function applyOrder(RecordQueryBuilder $builder, GridContext $grid, bool $selectsHidden): void
    {
        $builder->addPartOrders();
        foreach (array_filter($grid->state->get('order', $grid->definition->defaultOrder)) as $name => $direction) {
            $alias = $this->virtualFields->findAlias($grid, $name);
            if ($alias !== null && $selectsHidden) {
                $this->virtualFields->selectHidden($builder, $grid->fields[$name]);
            }
            $builder->addOrderBy(
                $alias ?? $builder->resolveIdentifierPath($builder->resolvePath($name)),
                $direction
            );
        }
    }
}
