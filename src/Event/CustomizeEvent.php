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

/**
 * Dispatched for every grid before its action builds a form or runs a query.
 */
final class CustomizeEvent extends AbstractGridEvent
{
    public const EVENT_NAME = 'f0ska.autogrid.customize';

    /**
     * Replaces the context for the rest of the request, including its error page.
     */
    public function setGrid(GridContext $grid): void
    {
        $this->grid = $grid;
    }
}
