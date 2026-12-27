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
use Symfony\Component\HttpFoundation\Response;

/**
 * @internal
 */
final class EditAction extends AbstractEntityAction
{
    public function __construct(
        private readonly EntityFormHandler $formHandler,
        private readonly GridEventDispatcher $events
    ) {
    }

    public function execute(GridContext $grid): Response|ActionTemplate
    {
        $entity = $this->loadEntity($grid);
        $this->events->dispatch(new EntityEvent($entity, $grid), EntityEvent::EDIT_EVENT_NAME);

        return $this->formHandler->handle($entity, $grid);
    }
}
