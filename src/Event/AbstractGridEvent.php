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
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Event of a grid; the rest of the request uses the context that its listeners leave.
 */
abstract class AbstractGridEvent extends Event
{
    public function __construct(private GridContext $grid)
    {
    }

    public function getGrid(): GridContext
    {
        return $this->grid;
    }

    public function setGrid(GridContext $grid): void
    {
        $this->grid = $grid;
    }
}
