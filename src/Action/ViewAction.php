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

use F0ska\AutoGridBundle\Event\EntityEvent;
use F0ska\AutoGridBundle\Event\GridEventDispatcher;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * @internal
 */
final class ViewAction extends AbstractEntityAction
{
    public function __construct(private readonly GridEventDispatcher $events)
    {
    }

    public function execute(GridContext $grid): ActionTemplate
    {
        $entity = $this->loadEntity($grid);
        $this->events->dispatch(new EntityEvent($entity, $grid), EntityEvent::VIEW_EVENT_NAME);

        return new ActionTemplate('action.view', ['entity' => $entity]);
    }
}
