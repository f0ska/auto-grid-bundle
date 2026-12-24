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
use F0ska\AutoGridBundle\Exception\InvalidQueryException;

/**
 * Lets filters, the search and the context restrict builders of their own and moves the results into the query.
 *
 * A result becomes a direct condition, or a subquery if a join could multiply or drop records of the query.
 *
 * @internal
 */
final class RestrictionBuilder
{
    /**
     * Restricts the query to the records that meet every restriction.
     *
     * @param list<list<Closure(RecordQueryBuilder): mixed>> $restrictions Calls of each restriction; a record meets it
     *     if it matches one of them. A call restricts the builder that it gets and returns a further condition: an
     *     empty string for none, null if every record matches.
     */
    public function apply(RecordQueryBuilder $query, array $restrictions): void
    {
        $known = [];
        foreach ($query->getParameters() as $parameter) {
            $known[$parameter->getName()] = true;
        }
        foreach ($restrictions as $calls) {
            $conditions = [];
            foreach ($calls as $call) {
                $part = $source = $query->createPart(false);
                $condition = $this->call($part, $call);
                if ($condition !== null && $part->getOtherAliases() !== []) {
                    $source = $query->createPart(true);
                    $this->call($source, $call);
                    $condition = $this->buildSubquery($query, $source);
                } elseif ($condition !== null) {
                    $this->checkGrouping($part);
                }
                $order = $this->readOrder($part);

                $parameters = $source->getUsedParameters((string) $condition) + $part->getUsedParameters($order);
                foreach (array_intersect_key($parameters, $known) as $name => $parameter) {
                    throw new InvalidQueryException(sprintf(
                        'The query of a grid has more than one parameter "%s"; use %s::bind() for a unique name.',
                        $name,
                        RecordQueryBuilder::class
                    ));
                }
                $known += $parameters;

                if ((string) $condition !== '') {
                    $query->adopt($source, $condition);
                    $conditions[] = $condition;
                }
                if ($order !== '') {
                    $query->keepOrder($part);
                }
            }
            if ($conditions !== []) {
                $query->andWhere('((' . implode(') OR (', $conditions) . '))');
            }
        }
    }

    /**
     * @param Closure(RecordQueryBuilder): mixed $call
     *
     * @return string|null Whole condition of the part, null if every record matches.
     */
    private function call(RecordQueryBuilder $part, Closure $call): ?string
    {
        $condition = $call($part);
        if ($condition === null) {
            return null;
        }
        $where = (string) $part->getDQLPart('where');
        if ((string) $condition !== '') {
            $where = $where === '' ? (string) $condition : sprintf('(%s) AND (%s)', $where, $condition);
            $part->where($where);
        }

        return $where;
    }

    private function buildSubquery(RecordQueryBuilder $query, RecordQueryBuilder $source): string
    {
        $metadata = $query->getEntityManager()->getClassMetadata($query->getRootEntities()[0]);
        $property = $metadata->getSingleIdentifierFieldName();
        $path = $source->getRootAliases()[0] . '.' . $property;
        $source->resetDQLPart('orderBy')
            ->distinct(false)
            ->select($metadata->hasAssociation($property) ? sprintf('IDENTITY(%s)', $path) : $path);

        return sprintf('%s.%s IN (%s)', $query->getRootAliases()[0], $property, $source->getDQL());
    }

    private function checkGrouping(RecordQueryBuilder $part): void
    {
        if ($part->getDQLPart('groupBy') !== [] || $part->getDQLPart('having') !== null) {
            throw new InvalidQueryException(
                'A filter condition or search service without a join cannot use groupBy() or having().'
            );
        }
    }

    /**
     * Reads the order that a part adds to the query, an empty string for none.
     */
    private function readOrder(RecordQueryBuilder $part): string
    {
        $order = implode(', ', $part->getDQLPart('orderBy'));
        if ($order === '') {
            return '';
        }

        $select = RecordQueryBuilder::removeLiterals(implode(', ', $part->getDQLPart('select')));
        preg_match_all('/\s(?!END\b)([a-z_]\w*)\s*(?:,|$)/i', $select, $matches);
        $unusable = [...$part->getOtherAliases(), ...array_diff($matches[1], $part->getAllAliases())];
        $pattern = sprintf('/(?<![\w.:?\\\\])(?:%s)(?![\w\\\\]|\s*\()/', implode('|', $unusable));
        if ($unusable !== [] && preg_match($pattern, RecordQueryBuilder::removeLiterals($order), $match) === 1) {
            throw new InvalidQueryException(sprintf(
                'The order of a filter condition or search service cannot use the alias "%s" of a join or a select;'
                . ' use fields of the grid entity and to-one paths of %s::resolvePath().',
                $match[0],
                RecordQueryBuilder::class
            ));
        }

        return $order;
    }
}
