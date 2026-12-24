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

namespace F0ska\AutoGridBundle\Builder;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Filter\FilterConditionInterface;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;
use F0ska\AutoGridBundle\Service\QueryFieldResolver;
use F0ska\AutoGridBundle\View\Helper\FieldValueHelper;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

use function Symfony\Component\String\u;

/**
 * @internal
 */
final class GridQueryBuilder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[AutowireLocator('autogrid.filter_condition', indexAttribute: 'key')]
        private readonly ContainerInterface $conditions,
        #[AutowireLocator('autogrid.search_service', indexAttribute: 'key')]
        private readonly ContainerInterface $searchServices,
        private readonly GridAccess $access,
        private readonly QueryFieldResolver $fieldResolver,
        private readonly FieldValueHelper $fieldValueHelper
    ) {
    }

    public function buildGridQuery(GridContext $grid, int $page, int $limit): Query
    {

        $builder = $this->buildGenericParts($grid);
        $this->buildFilters($builder, $grid);
        $this->buildSearch($builder, $grid);

        $aliases = $builder->getRootAliases();
        $builder->select(reset($aliases));
        $this->addVirtualDqlSelects($builder, $grid);
        $builder->setMaxResults($limit);
        $builder->setFirstResult(($page - 1) * $limit);
        $this->buildOrder($builder, $grid);

        return $builder->getQuery();
    }

    public function buildGridCountQuery(GridContext $grid): Query
    {
        $builder = $this->buildGenericParts($grid);
        $this->buildFilters($builder, $grid);
        $this->buildSearch($builder, $grid);
        $aliases = $builder->getRootAliases();
        $builder->select(sprintf('COUNT(DISTINCT %s.id)', reset($aliases)));
        return $builder->getQuery();
    }

    public function buildEntityQuery(GridContext $grid, object $entity): Query
    {
        $builder = $this->buildGenericParts($grid);
        $this->buildFilters($builder, $grid);

        $aliases = $builder->getRootAliases();
        $builder->select(reset($aliases));
        $this->addVirtualDqlSelects($builder, $grid);
        $builder->andWhere(reset($aliases) . ' = :entity');
        $builder->setParameter('entity', $entity);
        return $builder->getQuery();
    }

    public function buildGenericParts(GridContext $grid): QueryBuilder
    {
        $entityClass = $grid->definition->entityClass;
        $builder = $this->entityManager->createQueryBuilder();
        $alias = u($entityClass)->afterLast('\\')->camel()->toString();
        $builder->from($entityClass, $alias);

        if ($grid->scope->expression !== null) {
            $builder->andWhere($grid->scope->expression);
            // The builder changes the parameters that it holds.
            $builder->setParameters(new ArrayCollection(array_map(
                static fn(Parameter $parameter): Parameter => clone $parameter,
                $grid->scope->parameters
            )));
        }

        $this->applyContext($builder, $grid);

        return $builder;
    }

    private function applyContext(QueryBuilder $builder, GridContext $grid): void
    {
        foreach ($grid->scope->context as $field => $value) {
            $parameter = 'context_' . str_replace(['.', ':'], '_', $field);
            $builder->andWhere(sprintf('%s = :%s', $this->prepareField($builder, $field), $parameter));
            $builder->setParameter($parameter, $value);
        }
    }

    /**
     * Applies the filters of the state, whose fields were checked when the request was read.
     */
    private function buildFilters(QueryBuilder $builder, GridContext $grid): void
    {
        $filters = $grid->state->get('filter', []);
        foreach ($grid->fields as $name => $field) {
            $value = $filters[$name] ?? null;
            if ($value === null || $field->filter === null) {
                continue;
            }

            /** @var FilterConditionInterface $condition */
            $condition = $this->conditions->get($field->filter->condition);
            $paths = [$name, ...array_filter(
                $field->filter->additionalFields,
                fn(string $additional): bool => $this->access->isComparable($grid, $grid->fields[$additional])
            )];
            $expressions = [];
            foreach ($paths as $path) {
                $expressions[] = $condition->buildExpression(
                    $builder,
                    $this->prepareField($builder, $path),
                    $field,
                    $value,
                    $grid
                );
            }

            $expressions = array_values(array_filter(
                $expressions,
                static fn(mixed $expression): bool => $expression !== null
            ));
            if ($expressions !== []) {
                $builder->andWhere(
                    count($expressions) === 1 ? $expressions[0] : $builder->expr()->orX(...$expressions)
                );
            }
        }
    }

    private function buildSearch(QueryBuilder $builder, GridContext $grid): void
    {
        $search = $grid->definition->search;
        $value = $grid->state->get('search');
        if ($search === null || $value === null) {
            return;
        }

        /** @var SearchInterface $service */
        $service = $this->searchServices->get($search->service);
        $service->apply(
            $builder,
            $value['term'],
            $value['fields'] ?? $this->access->getSearchFields($grid),
            $grid
        );
    }

    private function buildOrder(QueryBuilder $builder, GridContext $grid): void
    {
        $order = $grid->state->get('order', $grid->definition->defaultOrder);
        foreach ($order as $key => $direction) {
            if ($direction !== null) {
                $builder->addOrderBy($this->prepareOrderField($builder, $key, $grid), $direction);
            }
        }
    }

    private function prepareOrderField(QueryBuilder $builder, string $name, GridContext $grid): string
    {
        return isset($this->getDqlFields($grid)[$name])
            ? $this->getDqlAlias($grid, $name)
            : $this->prepareField($builder, $name);
    }

    private function prepareField(QueryBuilder $builder, string $key): string
    {
        return $this->fieldResolver->resolve($builder, $key);
    }

    private function addVirtualDqlSelects(QueryBuilder $builder, GridContext $grid): void
    {
        foreach ($this->getDqlFields($grid) as $name => $field) {
            $builder->addSelect(sprintf(
                '(%s) AS %s',
                $this->buildVirtualDql($builder, $field),
                $this->getDqlAlias($grid, $name)
            ));
        }
    }

    private function getDqlAlias(GridContext $grid, string $name): string
    {
        return 'vdql_' . md5($grid->definition->entityClass . ':' . $name);
    }

    private function buildVirtualDql(QueryBuilder $builder, FieldDefinition $field): string
    {
        $aliases = $builder->getRootAliases();
        $rootAlias = reset($aliases);
        $thisAlias = $rootAlias;
        if ($field->parent !== null) {
            $thisAlias = $this->prepareField($builder, $field->name);
            $thisAlias = strstr($thisAlias, '.', true) ?: $thisAlias;
        }

        return str_replace(['{this}', '{root}'], [$thisAlias, $rootAlias], (string) $field->dql);
    }

    public function getHydratedResult(Query $query, GridContext $grid): array
    {
        $results = $query->getResult();
        return $this->hydrateVirtualDql($grid, $results);
    }

    public function getOneOrNullHydratedResult(Query $query, GridContext $grid): ?object
    {
        $result = $query->getOneOrNullResult();
        if ($result === null) {
            return null;
        }
        if (is_object($result)) {
            return $result;
        }
        $hydrated = $this->hydrateVirtualDql($grid, [$result]);
        return $hydrated[0] ?? null;
    }

    /**
     * @return array<string, FieldDefinition> Fields that a DQL subquery provides, by name.
     */
    public function getDqlFields(GridContext $grid): array
    {
        return array_filter(
            $grid->fields,
            static fn(FieldDefinition $field): bool => $field->kind === FieldKind::Virtual && $field->dql !== null
        );
    }

    private function hydrateVirtualDql(GridContext $grid, array $results): array
    {
        $dqlFields = $this->getDqlFields($grid);
        if ($results === [] || $dqlFields === []) {
            return $results;
        }

        foreach ($results as &$row) {
            if (!is_array($row)) {
                continue;
            }

            $entity = $this->extractEntityFromMixedResult($row, $grid->definition->entityClass);
            if ($entity === null) {
                continue;
            }

            foreach ($dqlFields as $name => $field) {
                $alias = $this->getDqlAlias($grid, $name);
                if (!array_key_exists($alias, $row)) {
                    continue;
                }

                $this->fieldValueHelper->setValue($entity, $field, $row[$alias]);
            }

            $row = $entity;
        }

        return $results;
    }

    private function extractEntityFromMixedResult(array $row, string $entityClass): ?object
    {
        foreach ($row as $value) {
            if ($value instanceof $entityClass) {
                return $value;
            }
        }

        return null;
    }
}
