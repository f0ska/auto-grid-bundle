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
use F0ska\AutoGridBundle\Event\GridEventDispatcher;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\View\GridViewFactory;

/**
 * @internal
 */
final class ErrorAction extends AbstractAction
{
    public function __construct(
        private readonly GridEventDispatcher $events,
        private readonly GridViewFactory $views
    ) {
    }

    public function isRestrictable(): bool
    {
        return false;
    }

    public function execute(GridContext $grid): ActionTemplate
    {
        $this->events->dispatch(new ErrorEvent($grid), ErrorEvent::EVENT_NAME);

        return new ActionTemplate('action.error', ['view' => $this->views->createPage($grid)]);
    }
}
