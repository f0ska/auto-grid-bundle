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
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * @internal
 */
final class CreateAction extends AbstractAction
{
    public function __construct(
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly EntityFormHandler $formHandler,
        private readonly GridEventDispatcher $events
    ) {
    }

    public function execute(GridContext $grid): Response|ActionTemplate
    {
        $entity = new ($grid->definition->entityClass)();
        foreach ($grid->scope->context as $field => $value) {
            $this->propertyAccessor->setValue($entity, $field, $value);
        }
        $this->events->dispatch(new EntityEvent($entity, $grid), EntityEvent::CREATE_EVENT_NAME);

        return $this->formHandler->handle($entity, $grid);
    }
}
