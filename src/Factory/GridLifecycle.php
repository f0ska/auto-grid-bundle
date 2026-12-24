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

namespace F0ska\AutoGridBundle\Factory;

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Action\ActionInterface;
use F0ska\AutoGridBundle\Action\ActionResult;
use F0ska\AutoGridBundle\Action\GridEventDispatcher;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\GridActionNotFoundException;
use F0ska\AutoGridBundle\Exception\GridException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Metadata\DefinitionChecker;
use F0ska\AutoGridBundle\Request\GridRequest;
use F0ska\AutoGridBundle\Request\NavigationStorage;
use F0ska\AutoGridBundle\Request\RequestParser;
use F0ska\AutoGridBundle\Request\StateNormalizer;
use F0ska\AutoGridBundle\Request\StateValidator;
use F0ska\AutoGridBundle\Service\ConfigurationService;
use F0ska\AutoGridBundle\Service\ViewService;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\HttpFoundation\Request;

/**
 * Runs the action that a request, the stored navigation or the controller chooses for a grid.
 *
 * @internal
 */
final class GridLifecycle
{
    /** Actions whose request belongs to the page of the action "grid". */
    private const array GRID_PAGE_ACTIONS = ['filter', 'advanced_filter', 'search', 'export', 'mass'];

    public function __construct(
        #[AutowireLocator('autogrid.action', indexAttribute: 'key')]
        private readonly ContainerInterface $actions,
        private readonly GridAccess $access,
        private readonly RequestParser $requestParser,
        private readonly NavigationStorage $navigation,
        private readonly StateNormalizer $stateNormalizer,
        private readonly StateValidator $stateValidator,
        private readonly DefinitionChecker $definitionChecker,
        private readonly GridEventDispatcher $events,
        private readonly ViewService $viewService,
        private readonly ConfigurationService $configuration
    ) {
    }

    /**
     * @param GridContext $grid Context with the initial action and without a state.
     */
    public function run(GridContext $grid, Request $request): AutoGrid
    {
        $gridRequest = new GridRequest($grid->id, $grid->action, $grid->initialParameters);
        $failure = null;
        try {
            $gridRequest = $this->chooseRequest($gridRequest, $request);
        } catch (GridException $exception) {
            $failure = $exception;
        }
        try {
            $result = $this->customize($grid, $gridRequest, $failure);
            if ($result instanceof GridContext) {
                $result = $this->execute($result);
            }
        } catch (GridException $exception) {
            $lastGrid = $this->events->releaseLastGrid($grid)->with(action: $gridRequest->action);
            $result = $this->createError($lastGrid, $exception);
        }
        $this->events->releaseLastGrid($grid);

        $autoGrid = new AutoGrid($grid->id);
        if ($result->response !== null) {
            $autoGrid->setResponse($result->response);
        } else {
            $autoGrid->setTemplate($result->template);
            $autoGrid->setContext($result->variables);
        }

        return $autoGrid;
    }

    /**
     * Reads the state and lets listeners change the context; a listener may also end the request with a response.
     *
     * @param GridException|null $failure Reason why the request could not be read; listeners run nevertheless.
     *
     * @throws GridException
     */
    private function customize(
        GridContext $grid,
        GridRequest $gridRequest,
        ?GridException $failure
    ): GridContext|ActionResult {
        $definition = $grid->definition;
        $grid = $grid->with(action: $gridRequest->action);
        if ($failure === null) {
            try {
                $grid = $grid->with(state: $this->stateNormalizer->createState($gridRequest->parameters, $grid));
            } catch (GridException $exception) {
                $failure = $exception;
            }
        }
        if ($failure !== null) {
            $grid = $grid->with(message: $failure->getMessage());
        }

        $isOnGridPage = in_array($gridRequest->action, self::GRID_PAGE_ACTIONS, true);
        $event = new CustomizeEvent(
            $isOnGridPage ? $grid->with(action: 'grid') : $grid,
            $gridRequest->action
        );
        try {
            $grid = $this->events->dispatch($event, CustomizeEvent::EVENT_NAME)->with(action: $gridRequest->action);
        } finally {
            if ($gridRequest->isReceived && $event->getResponse() === null && $this->isNavigation($gridRequest)) {
                $this->navigation->store($gridRequest);
            }
        }
        if ($event->getResponse() !== null) {
            return ActionResult::response($grid, $event->getResponse());
        }
        if ($grid->definition !== $definition) {
            $this->definitionChecker->check($grid->definition);
        }
        if ($failure !== null) {
            throw $failure;
        }

        return $grid;
    }

    /**
     * @param GridRequest $initial Request that the controller chose for the first page.
     *
     * @throws InvalidGridParameterException if the request is malformed
     */
    private function chooseRequest(GridRequest $initial, Request $request): GridRequest
    {
        $gridRequest = $this->requestParser->parse($request);
        if ($gridRequest?->gridId === $initial->gridId) {
            return $gridRequest;
        }
        $stored = $gridRequest === null ? null : $this->navigation->restore($initial->gridId);

        return $stored !== null && $this->isNavigation($stored) ? $stored : $initial;
    }

    private function isNavigation(GridRequest $request): bool
    {
        return $this->actions->has($request->action) && $this->getAction($request->action)->isNavigation();
    }

    private function execute(GridContext $grid): ActionResult
    {
        if (!$this->actions->has($grid->action)) {
            throw new GridActionNotFoundException();
        }
        if (!$this->access->isGranted($grid, $grid->action)) {
            throw new GridAccessDeniedException();
        }
        $action = $this->getAction($grid->action);
        if ($action->isIdRequired() && !$grid->state->has('id')) {
            throw new InvalidGridParameterException('Bad Request');
        }
        $this->stateValidator->validate($grid);

        return $this->complete($action->execute($grid));
    }

    /**
     * Adds what every template can use.
     */
    private function complete(ActionResult $result): ActionResult
    {
        return $result->response !== null ? $result : ActionResult::template(
            $result->grid,
            $result->grid->definition->templates[$result->template]
                ?? $this->configuration->findTemplate($result->template)
                ?? $result->template,
            [
                'grid' => $result->grid,
                'view' => $result->variables['view'] ?? $this->viewService->prepareView($result->grid),
            ] + $result->variables
        );
    }

    private function createError(GridContext $grid, GridException $exception): ActionResult
    {
        $grid = $grid->with(message: $exception->getMessage());
        try {
            return $this->complete($this->getAction('error')->execute($grid));
        } catch (GridException $exception) {
            $grid = $this->events->releaseLastGrid($grid)->with(message: $exception->getMessage());

            return $this->complete(ActionResult::template(
                $grid,
                'action.error',
                ['view' => $this->viewService->prepareErrorView($grid)]
            ));
        }
    }

    private function getAction(string $code): ActionInterface
    {
        return $this->actions->get($code);
    }
}
