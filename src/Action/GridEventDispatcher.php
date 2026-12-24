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
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Dispatches the events of a grid under their name and under the names with a suffix.
 *
 * @internal
 */
final class GridEventDispatcher
{
    public function __construct(private readonly EventDispatcherInterface $dispatcher)
    {
    }

    /**
     * @param string ...$suffixes Suffixes besides the grid id.
     */
    public function dispatch(AbstractGridEvent $event, string $name, string ...$suffixes): void
    {
        $suffixes[] = $event->getGrid()->id;
        $this->dispatcher->dispatch($event, $name);
        foreach ($suffixes as $suffix) {
            $this->dispatcher->dispatch($event, $name . '.' . $suffix);
        }
    }
}
