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

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Builder\EntityBuilder;
use F0ska\AutoGridBundle\Event\EntityEvent;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Service\FormProcessorService;

final class EditAction extends AbstractEntityAction
{
    public function __construct(
        EntityBuilder $entityBuilder,
        GridAccess $access,
        private readonly FormProcessorService $formProcessor,
        private readonly SaveRedirect $saveRedirect,
        private readonly GridEventDispatcher $events
    ) {
        parent::__construct($entityBuilder, $access);
    }

    public function execute(GridContext $grid): ActionResult
    {
        $entity = $this->loadEntity($grid);
        $grid = $this->events->dispatch(new EntityEvent($entity, $grid), EntityEvent::EDIT_EVENT_NAME);
        $result = $this->formProcessor->process($entity, $grid);

        return $result->success
            ? ActionResult::response(
                $result->grid,
                $this->saveRedirect->create($result->grid, $entity, $result->form->getExtraData()['redirect'] ?? null)
            )
            : ActionResult::template(
                $result->grid,
                'action.form',
                ['entity' => $entity, 'form' => $result->form->createView()]
            );
    }

    public function isNavigation(): bool
    {
        return true;
    }
}
