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
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Exception\InvalidQueryException;

/**
 * Lets code restrict builders of its own and moves the results into the query that contains them.
 *
 * A result becomes a direct condition, or a subquery if a join could multiply or drop records of the outer query.
 *
 * @internal
 */
final class RestrictionBuilder
{
    public function __construct(private readonly BuilderRegistry $registry)
    {
    }

    /**
     * Restricts the query to the records that meet every restriction.
     *
     * @param list<list<Closure(QueryBuilder): ?string>> $restrictions Calls of each restriction; a record meets it if
     *     it matches one of them. A call restricts the builder that it gets and returns the condition: an empty string
     *     if only joins or a grouping restrict it, null if every record matches.
     *
     * @return list<DqlFragment> Orders that the calls added.
     */
    public function apply(QueryBuilder $outer, array $restrictions): array
    {
        $orders = $known = [];
        foreach ($outer->getParameters() as $parameter) {
            $known[$parameter->getName()] = $parameter;
        }
        foreach ($restrictions as $calls) {
            $conditions = [];
            foreach ($calls as $call) {
                $builder = $this->registry->createForCall($outer);
                $condition = $this->buildCondition($outer, $builder, $call($builder), $call);
                $order = $this->readOrder($builder);

                $parameters = ($condition->parameters ?? []) + ($order->parameters ?? []);
                foreach (array_intersect_key($parameters, $known) as $name => $parameter) {
                    throw new InvalidQueryException(sprintf(
                        'The query of a grid has more than one parameter "%s"; use %s::bind() for a unique name.',
                        $name,
                        QueryBuilderHelper::class
                    ));
                }
                $known += $parameters;

                if ($condition !== null) {
                    $this->addDependencies($outer, $condition);
                    $conditions[] = $condition->dql;
                }
                if ($order !== null) {
                    $orders[] = $order;
                }
            }
            if ($conditions !== []) {
                $outer->andWhere('((' . implode(') OR (', $conditions) . '))');
            }
        }

        return $orders;
    }

    public function applyOrder(QueryBuilder $outer, DqlFragment $order): void
    {
        $this->addDependencies($outer, $order);
        $outer->add('orderBy', $order->dql, true);
    }

    /**
     * @param string|null $condition Result of the call for the builder.
     * @param Closure(QueryBuilder): ?string $call
     */
    private function buildCondition(
        QueryBuilder $outer,
        QueryBuilder $builder,
        ?string $condition,
        Closure $call
    ): ?DqlFragment {
        if ($condition === null) {
            return null;
        }
        if ($this->findOtherAliases($builder) !== []) {
            return $this->buildSubquery($outer, $call);
        }
        if ($builder->getDQLPart('groupBy') !== [] || $builder->getDQLPart('having') !== null) {
            throw new InvalidQueryException(
                'A filter condition or search service without a join cannot use groupBy() or having().'
            );
        }

        return $condition === '' ? null : $this->createFragment($builder, $condition);
    }

    /**
     * @param Closure(QueryBuilder): ?string $call
     */
    private function buildSubquery(QueryBuilder $outer, Closure $call): DqlFragment
    {
        $builder = $this->registry->createForSubquery($outer);
        $condition = (string) $call($builder);
        $builder->resetDQLPart('where');
        if ($condition !== '') {
            $builder->where($condition);
        }

        $metadata = $this->registry->getMetadata($outer);
        $property = $metadata->getSingleIdentifierFieldName();
        $path = $builder->getRootAliases()[0] . '.' . $property;
        $builder->resetDQLPart('orderBy');
        $builder->distinct(false)->select($metadata->hasAssociation($property) ? sprintf('IDENTITY(%s)', $path) : $path);
        $dql = sprintf('%s.%s IN (%s)', $outer->getRootAliases()[0], $property, $builder->getDQL());

        return new DqlFragment($dql, [], $this->findParameters($builder, $dql));
    }

    /**
     * Reads the order from the builder with the alias of the outer query.
     */
    private function readOrder(QueryBuilder $builder): ?DqlFragment
    {
        $dql = implode(', ', $builder->getDQLPart('orderBy'));
        if ($dql === '') {
            return null;
        }

        $select = $this->removeLiterals(implode(', ', $builder->getDQLPart('select')));
        preg_match_all('/\s(?!END\b)([a-z_]\w*)\s*(?:,|$)/i', $select, $matches);
        $unusable = array_diff(
            [...$this->findOtherAliases($builder), ...$matches[1]],
            [$builder->getRootAliases()[0]],
            $this->registry->getState($builder)->toOneJoins
        );
        $pattern = sprintf('/(?<![\w.:?\\\\])(?:%s)(?![\w\\\\]|\s*\()/', implode('|', $unusable));
        if ($unusable !== [] && preg_match($pattern, $this->removeLiterals($dql), $match) === 1) {
            throw new InvalidQueryException(sprintf(
                'The order of a filter condition or search service cannot use the alias "%s" of a join or a select;'
                . ' use fields of the grid entity and to-one paths of %s::resolvePath().',
                $match[0],
                QueryBuilderHelper::class
            ));
        }

        return $this->createFragment($builder, $dql);
    }

    /**
     * Returns the aliases that could multiply or drop records: all but the root and to-one joins of the bundle.
     *
     * @return list<string>
     */
    private function findOtherAliases(QueryBuilder $builder): array
    {
        return array_values(array_diff(
            $builder->getAllAliases(),
            [$builder->getRootAliases()[0]],
            $this->registry->getState($builder)->toOneJoins
        ));
    }

    /**
     * Collects the joins and parameters that a text names; others have no effect.
     */
    private function createFragment(QueryBuilder $builder, string $dql): DqlFragment
    {
        $paths = array_filter(
            $this->registry->getState($builder)->toOneJoins,
            static fn(string $alias): bool => preg_match('/\b' . $alias . '\b/', $dql) === 1
        );

        return new DqlFragment($dql, array_keys($paths), $this->findParameters($builder, $dql));
    }

    /**
     * @return array<array-key, Parameter> By name.
     */
    private function findParameters(QueryBuilder $builder, string $dql): array
    {
        $dql = $this->removeLiterals($dql);
        $parameters = [];
        foreach ($builder->getParameters() as $parameter) {
            if (preg_match('/[:?]' . preg_quote((string) $parameter->getName(), '/') . '(?!\w)/', $dql) === 1) {
                $parameters[$parameter->getName()] = $parameter;
            }
        }

        return $parameters;
    }

    private function addDependencies(QueryBuilder $outer, DqlFragment $fragment): void
    {
        foreach ($fragment->paths as $path) {
            $this->registry->join($outer, $path);
        }
        foreach ($fragment->parameters as $name => $parameter) {
            // The condition and the order of one call share their parameters.
            if ($outer->getParameter($name) === null) {
                $outer->getParameters()->add($parameter);
            }
        }
    }

    private function removeLiterals(string $dql): string
    {
        return (string) preg_replace("/'(?:[^']|'')*'/", "''", $dql);
    }
}
