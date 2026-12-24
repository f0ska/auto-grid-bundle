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

use F0ska\AutoGridBundle\Event\ErrorEvent;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Service\ViewService;

final class ErrorAction extends AbstractAction
{
    public function __construct(
        private readonly GridEventDispatcher $events,
        private readonly ViewService $viewService
    ) {
    }

    public function isRestrictable(): bool
    {
        return false;
    }

    public function execute(GridContext $grid): ActionResult
    {
        $grid = $this->events->dispatch(new ErrorEvent($grid), ErrorEvent::EVENT_NAME);

        return ActionResult::template(
            $grid,
            'action.error',
            ['view' => $this->viewService->prepareErrorView($grid)]
        );
    }
}
