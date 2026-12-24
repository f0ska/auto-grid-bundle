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

namespace F0ska\AutoGridBundle\Action;

use F0ska\AutoGridBundle\Event\AbstractGridEvent;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Dispatches the events of a grid under their name and under the names with a suffix.
 *
 * @internal
 */
final class GridEventDispatcher
{
    /** Context that the listeners left last, for the error page of an action that fails after an event. */
    private ?GridContext $lastGrid = null;

    public function __construct(private readonly EventDispatcherInterface $dispatcher)
    {
    }

    /**
     * @param string ...$suffixes Suffixes besides the grid id.
     *
     * @return GridContext Context that the listeners leave.
     */
    public function dispatch(AbstractGridEvent $event, string $name, string ...$suffixes): GridContext
    {
        $suffixes[] = $event->getGrid()->id;
        try {
            $this->dispatcher->dispatch($event, $name);
            foreach ($suffixes as $suffix) {
                $this->dispatcher->dispatch($event, $name . '.' . $suffix);
            }
        } finally {
            $this->lastGrid = $event->getGrid();
        }

        return $event->getGrid();
    }

    /**
     * Returns the context that the last event of the same grid left, or the given one; forgets the event.
     */
    public function releaseLastGrid(GridContext $grid): GridContext
    {
        $lastGrid = $this->lastGrid;
        $this->lastGrid = null;

        return $lastGrid?->containerId === $grid->containerId ? $lastGrid : $grid;
    }
}
