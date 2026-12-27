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

namespace F0ska\AutoGridBundle\View;

use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Pages of a grid, as the templates show them.
 */
final readonly class Pagination
{
    /** Pages shown on each side of the present one. */
    private const int NEIGHBOURS = 3;

    /** Pages shown at an end of the list that the present page is close to. */
    private const int END_PAGES = 9;

    /** @var array<int, int> Page to show for each selectable limit, so that the first record stays visible. */
    public array $limits;

    /** @var list<int|null> Page numbers to show; null for a gap. */
    public array $pages;

    /**
     * @param int[] $limits
     */
    public function __construct(
        public int $count,
        public int $page,
        public int $limit,
        array $limits
    ) {
        $firstRecord = ($page - 1) * $limit;
        $this->limits = array_combine(
            $limits,
            array_map(static fn(int $other): int => intdiv($firstRecord, $other) + 1, $limits)
        );
        $this->pages = $this->buildPages(max(1, (int) ceil($count / $limit)));
    }

    /**
     * Reads page and limit from the state of the grid; a page outside the result becomes the first one.
     */
    public static function create(GridContext $grid, int $count): self
    {
        $limits = $grid->definition->pageLimits;
        $limit = $grid->state->get('limit');
        if (!in_array($limit, $limits, true)) {
            $limit = $limits[0];
        }
        $page = $grid->state->get('page', 1);

        return new self($count, $page <= ceil($count / $limit) ? $page : 1, $limit, $limits);
    }

    /**
     * @return list<int|null>
     */
    private function buildPages(int $lastPage): array
    {
        $isNearEnd = static fn(int $distance): bool => $distance <= self::NEIGHBOURS + 2;
        $leftCount = $isNearEnd($this->page - 1) ? self::END_PAGES : 1;
        $rightCount = $isNearEnd($lastPage - $this->page) ? self::END_PAGES : 1;

        $pages = [];
        $previous = 0;
        $shown = [
            ...range(1, $leftCount),
            ...range($this->page - self::NEIGHBOURS, $this->page + self::NEIGHBOURS),
            ...range($lastPage - $rightCount + 1, $lastPage),
        ];
        sort($shown);
        foreach (array_unique($shown) as $page) {
            if ($page < 1 || $page > $lastPage) {
                continue;
            }
            if ($page > $previous + 1) {
                $pages[] = null;
            }
            $pages[] = $previous = $page;
        }

        return $pages;
    }
}
