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
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordLoader;

final class ViewAction extends AbstractEntityAction
{
    public function __construct(
        RecordLoader $recordLoader,
        private readonly GridEventDispatcher $events
    ) {
        parent::__construct($recordLoader);
    }

    public function execute(GridContext $grid): ActionResult
    {
        $entity = $this->loadEntity($grid);
        $grid = $this->events->dispatch(new EntityEvent($entity, $grid), EntityEvent::VIEW_EVENT_NAME);

        return ActionResult::template($grid, 'action.view', ['entity' => $entity]);
    }

    public function isNavigation(): bool
    {
        return true;
    }
}
