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

    public function execute(GridContext $grid): ActionTemplate
    {
        $builder = $this->queryFactory->createUnorderedBuilder($grid);
        $count = $this->queryFactory->count($builder);
        $pagination = $this->paginationBuilder->build($grid, $count);
        if ($pagination['page'] !== $grid->state->get('page', 1)) {
            $grid = $grid->with(state: $grid->state->with(['page' => null]));
        }
        $view = $this->viewService->prepareView($grid, $pagination);

        $entities = $this->queryFactory->loadPage($builder, $grid, $pagination['page'], $pagination['limit']);

        $this->events->dispatch(new GridEvent($entities, $count, $grid), GridEvent::EVENT_NAME);

        return new ActionTemplate('action.grid', ['grid' => $grid, 'rows' => $entities, 'view' => $view]);
    }
}
