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
use Doctrine\ORM\QueryBuilder;

/**
 * Records that a grid shows, counted and read by pages with the same restrictions.
 *
 * @internal
 */
final readonly class RecordList
{
    /**
     * @param QueryBuilder $builder All records, without order.
     * @param Closure(QueryBuilder): list<object> $load Orders a page of the records and loads it.
     */
    public function __construct(
        private QueryBuilder $builder,
        private Closure $load
    ) {
    }

    public function count(): int
    {
        // No join of the query multiplies its records.
        return (int) (clone $this->builder)->select('COUNT(1)')->getQuery()->getSingleScalarResult();
    }

    /**
     * @return list<object>
     */
    public function getPage(int $page, int $limit): array
    {
        $builder = clone $this->builder;

        return ($this->load)($builder->setFirstResult(($page - 1) * $limit)->setMaxResults($limit));
    }
}
