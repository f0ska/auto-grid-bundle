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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Condition\FilterExpressionConditionInterface;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Model\Parameters;
use F0ska\AutoGridBundle\Search\SearchServiceRegistry;
use F0ska\AutoGridBundle\Service\FilterConditionListService;
use F0ska\AutoGridBundle\Service\QueryFieldResolver;
use F0ska\AutoGridBundle\View\Helper\FieldValueHelper;

use function Symfony\Component\String\u;

class GridQueryBuilder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FilterConditionListService $conditionList,
        private readonly SearchServiceRegistry $searchServiceRegistry,
        private readonly QueryFieldResolver $fieldResolver,
        private readonly FieldValueHelper $fieldValueHelper
    ) {
    }

    public function buildGridQuery(Parameters $parameters): Query
    {
        $page = $parameters->view->pagination['page'];
        $limit = $parameters->view->pagination['limit'];

        $builder = $this->buildGenericParts($parameters);
        $this->buildFilters($builder, $parameters);
        $this->buildSearch($builder, $parameters);

        $aliases = $builder->getRootAliases();
        $builder->select(reset($aliases));
        $this->addVirtualDqlSelects($builder, $parameters);
        $builder->setMaxResults($limit);
        $builder->setFirstResult(($page - 1) * $limit);
        $this->buildOrder($builder, $parameters);

        return $builder->getQuery();
    }

    public function buildGridCountQuery(Parameters $parameters): Query
    {
        $builder = $this->buildGenericParts($parameters);
        $this->buildFilters($builder, $parameters);
        $this->buildSearch($builder, $parameters);
        $aliases = $builder->getRootAliases();
        $builder->select(sprintf('COUNT(DISTINCT %s.id)', reset($aliases)));
        return $builder->getQuery();
    }

    public function buildEntityQuery(Parameters $parameters, object $entity): Query
    {
        $builder = $this->buildGenericParts($parameters);
        $this->buildFilters($builder, $parameters);

        $aliases = $builder->getRootAliases();
        $builder->select(reset($aliases));
        $this->addVirtualDqlSelects($builder, $parameters);
        $builder->andWhere(reset($aliases) . ' = :entity');
        $builder->setParameter('entity', $entity);
        return $builder->getQuery();
    }

    public function buildGenericParts(Parameters $parameters): QueryBuilder
    {
        $entityClass = $parameters->definition->entityClass;
        $builder = $this->entityManager->createQueryBuilder();
        $alias = u($entityClass)->afterLast('\\')->camel()->toString();
        $builder->from($entityClass, $alias);

        if ($parameters->query['expression']) {
            $builder->andWhere($parameters->query['expression']);
            if ($parameters->query['parameters']) {
                $builder->setParameters(clone $parameters->query['parameters']);
            }
        }

        $this->applyContext($builder, $parameters);

        return $builder;
    }

    private function applyContext(QueryBuilder $builder, Parameters $parameters): void
    {
        foreach ($parameters->query['context'] ?? [] as $field => $value) {
            $parameter = 'context_' . str_replace(['.', ':'], '_', $field);
            $builder->andWhere(sprintf('%s = :%s', $this->prepareField($builder, $field), $parameter));
            $builder->setParameter($parameter, $value);
        }
    }

    private function buildFilters(QueryBuilder $builder, Parameters $parameters): void
    {
        $filters = $parameters->request['filter'] ?? [];
        foreach ($parameters->fields as $field) {
            $filter = $field->definition->filter;
            if (!isset($filters[$field->name]) || !$field->canFilter || $filter === null) {
                continue;
            }

            $column = $this->prepareField($builder, $field->name);
            $condition = $this->conditionList->get($filter->condition);
            if ($filter->additionalFields === []) {
                $condition->apply($builder, $column, $field, $filters[$field->name]);
                continue;
            }

            if (!$condition instanceof FilterExpressionConditionInterface) {
                throw new InvalidGridParameterException(sprintf(
                    'Invalid request parameter: filter condition "%s" does not support additional fields',
                    $filter->condition
                ));
            }

            $expressions = [$condition->buildExpression($builder, $column, $field, $filters[$field->name])];
            foreach ($filter->additionalFields as $additionalField) {
                $expressions[] = $condition->buildExpression(
                    $builder,
                    $this->prepareField($builder, $additionalField),
                    $field,
                    $filters[$field->name]
                );
            }

            $expressions = array_filter($expressions, static fn(mixed $expression): bool => $expression !== null);
            if ($expressions !== []) {
                $builder->andWhere($builder->expr()->orX(...$expressions));
            }
        }
    }

    private function buildSearch(QueryBuilder $builder, Parameters $parameters): void
    {
        $term = $parameters->request['search']['term'] ?? null;
        if (!is_string($term) || $term === '') {
            return;
        }

        $search = $parameters->definition->search;
        if ($search === null) {
            return;
        }
        $service = $this->searchServiceRegistry->get($search->service);
        $fields = $parameters->request['search']['fields'] ?? $search->fields;
        $service->apply($builder, $term, $fields, $parameters);
    }

    private function buildOrder(QueryBuilder $builder, Parameters $parameters): void
    {
        $order = $parameters->request['order'] ?? $parameters->definition->defaultOrder;
        foreach ($order as $key => $direction) {
            $builder->addOrderBy($this->prepareOrderField($builder, $key, $parameters), $direction);
        }
    }

    private function prepareOrderField(QueryBuilder $builder, string $name, Parameters $parameters): string
    {
        return isset($parameters->getDqlFields()[$name])
            ? $this->getDqlAlias($parameters, $name)
            : $this->prepareField($builder, $name);
    }

    private function prepareField(QueryBuilder $builder, string $key): string
    {
        return $this->fieldResolver->resolve($builder, $key);
    }

    private function addVirtualDqlSelects(QueryBuilder $builder, Parameters $parameters): void
    {
        foreach ($parameters->getDqlFields() as $name => $field) {
            $builder->addSelect(sprintf(
                '(%s) AS %s',
                $this->buildVirtualDql($builder, $field->definition),
                $this->getDqlAlias($parameters, $name)
            ));
        }
    }

    private function getDqlAlias(Parameters $parameters, string $name): string
    {
        return 'vdql_' . md5($parameters->definition->entityClass . ':' . $name);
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

    public function getHydratedResult(Query $query, Parameters $parameters): array
    {
        $results = $query->getResult();
        return $this->hydrateVirtualDql($parameters, $results);
    }

    public function getOneOrNullHydratedResult(Query $query, Parameters $parameters): ?object
    {
        $result = $query->getOneOrNullResult();
        if ($result === null) {
            return null;
        }
        if (is_object($result)) {
            return $result;
        }
        $hydrated = $this->hydrateVirtualDql($parameters, [$result]);
        return $hydrated[0] ?? null;
    }

    private function hydrateVirtualDql(Parameters $parameters, array $results): array
    {
        $dqlFields = $parameters->getDqlFields();
        if ($results === [] || $dqlFields === []) {
            return $results;
        }

        foreach ($results as &$row) {
            if (!is_array($row)) {
                continue;
            }

            $entity = $this->extractEntityFromMixedResult($row, $parameters->definition->entityClass);
            if ($entity === null) {
                continue;
            }

            foreach ($dqlFields as $name => $field) {
                $alias = $this->getDqlAlias($parameters, $name);
                if (!array_key_exists($alias, $row)) {
                    continue;
                }

                $this->fieldValueHelper->setValue(
                    $entity,
                    $field,
                    $row[$alias]
                );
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
