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

use F0ska\AutoGridBundle\Event\GridEvent;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\GridQueryFactory;
use F0ska\AutoGridBundle\Service\PaginationBuilder;
use F0ska\AutoGridBundle\Service\ViewService;

final class GridAction extends AbstractAction
{
    public function __construct(
        private readonly GridQueryFactory $queryFactory,
        private readonly PaginationBuilder $paginationBuilder,
        private readonly ViewService $viewService,
        private readonly GridEventDispatcher $events
    ) {
    }

    public function execute(GridContext $grid): ActionResult
    {
        $records = $this->queryFactory->createList($grid);
        $count = $records->count();
        $pagination = $this->paginationBuilder->build($grid, $count);
        if ($pagination['page'] !== $grid->state->get('page', 1)) {
            $grid = $grid->with(state: $grid->state->with(['page' => null]));
        }
        $view = $this->viewService->prepareView($grid, $pagination);

        $entities = $records->getPage($pagination['page'], $pagination['limit']);

        $displayedGrid = $this->events->dispatch(new GridEvent($entities, $count, $grid), GridEvent::EVENT_NAME);
        if ($displayedGrid !== $grid) {
            $this->viewService->updateDisplay($view, $displayedGrid);
        }

        return ActionResult::template($displayedGrid, 'action.grid', ['rows' => $entities, 'view' => $view]);
    }

    public function isNavigation(): bool
    {
        return true;
    }
}
