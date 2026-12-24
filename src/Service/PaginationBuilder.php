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

namespace F0ska\AutoGridBundle\Service;

use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * @internal
 */
final class PaginationBuilder
{
    /**
     * @return array{page: int, count: int, limit: int, limits: list<int>} The first page if the requested one is empty.
     */
    public function build(GridContext $grid, int $count): array
    {
        $limits = $grid->definition->pageLimits;
        $limit = $grid->state->get('limit');
        if (!in_array($limit, $limits, true)) {
            $limit = $limits[0];
        }
        $page = $grid->state->get('page', 1);

        return [
            'limits' => $limits,
            'limit'  => $limit,
            'page'   => $page <= ceil($count / $limit) ? $page : 1,
            'count'  => $count,
        ];
    }
}
