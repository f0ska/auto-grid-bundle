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

namespace F0ska\AutoGridBundle\Event;

use F0ska\AutoGridBundle\Grid\GridContext;

final class GridEvent extends AbstractGridEvent
{
    public const EVENT_NAME = 'f0ska.autogrid.entity.grid';

    public function __construct(
        private readonly array $entities,
        private readonly int $count,
        GridContext $grid
    ) {
        parent::__construct($grid);
    }

    public function getEntities(): array
    {
        return $this->entities;
    }

    public function getCount(): int
    {
        return $this->count;
    }
}
