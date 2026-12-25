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
use F0ska\AutoGridBundle\Action\ActionTemplate;
use F0ska\AutoGridBundle\Action\GridEventDispatcher;
use F0ska\AutoGridBundle\Action\StateValidator;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\GridActionNotFoundException;
use F0ska\AutoGridBundle\Exception\GridEntityNotFoundException;
use F0ska\AutoGridBundle\Exception\GridException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridRequest;
use F0ska\AutoGridBundle\Request\NavigationStorage;
use F0ska\AutoGridBundle\Request\RequestParser;
use F0ska\AutoGridBundle\Request\StateNormalizer;
use F0ska\AutoGridBundle\View\GridViewFactory;
use F0ska\AutoGridBundle\View\TemplateResolver;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs the action that a request, the stored navigation or the controller chooses for a grid.
 *
 * @internal
 */
final class GridLifecycle
{
    public function __construct(
        #[AutowireLocator('autogrid.action', indexAttribute: 'key')]
        private readonly ContainerInterface $actions,
        private readonly GridAccess $access,
        private readonly RequestParser $requestParser,
        private readonly NavigationStorage $navigation,
        private readonly StateNormalizer $stateNormalizer,
        private readonly StateValidator $stateValidator,
        private readonly GridEventDispatcher $events,
        private readonly GridViewFactory $views,
        private readonly TemplateResolver $templates
    ) {
    }

    /**
     * @param GridContext $grid Context with the initial action and without a state.
     */
    public function run(GridContext $grid, Request $request): AutoGrid
    {
        try {
            $received = $this->requestParser->parse($request);
        } catch (InvalidGridParameterException $exception) {
            return $this->createErrorPage($grid, $exception);
        }
        if ($received?->gridId === $grid->id) {
            return $this->runRequest($grid, $received);
        }

        $initial = new GridRequest($grid->id, $grid->action, $grid->initialParameters);
        $restored = $received === null ? null : $this->navigation->restore($grid->id);

        return $restored === null
            ? $this->runRequest($grid, $initial)
            : $this->runRequest($grid, $restored, $initial);
    }

    /**
     * @param GridRequest|null $fallback Request to run if the record of the first one does not exist.
     */
    private function runRequest(GridContext $grid, GridRequest $gridRequest, ?GridRequest $fallback = null): AutoGrid
    {
        $original = $grid;
        try {
            $grid = $grid->with(action: $gridRequest->action);
            $grid = $grid->with(state: $this->stateNormalizer->createState($gridRequest->parameters, $grid));

            $event = new CustomizeEvent($grid);
            try {
                $this->events->dispatch($event, CustomizeEvent::EVENT_NAME);
            } finally {
                $grid = $event->getGrid();
            }

            $autoGrid = $this->createResult($grid, $this->execute($grid));
            if ($gridRequest->isReceived && $autoGrid->getResponse() === null) {
                $this->navigation->store($gridRequest);
            }

            return $autoGrid;
        } catch (GridException $exception) {
            if ($fallback !== null && $exception instanceof GridEntityNotFoundException) {
                return $this->runRequest($original, $fallback);
            }

            return $this->createErrorPage($grid, $exception);
        }
    }

    private function createErrorPage(GridContext $grid, GridException $exception): AutoGrid
    {
        $grid = $grid->with(message: $exception->getMessage());

        return $this->createResult($grid, $this->getAction('error')->execute($grid));
    }

    /**
     * @throws GridException
     */
    private function execute(GridContext $grid): Response|ActionTemplate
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

        return $action->execute($grid);
    }

    private function createResult(GridContext $grid, Response|ActionTemplate $result): AutoGrid
    {
        $autoGrid = new AutoGrid($grid->id);
        if ($result instanceof Response) {
            $autoGrid->setResponse($result);

            return $autoGrid;
        }

        $variables = $result->variables + ['grid' => $grid];
        $variables['view'] ??= $this->views->createRecordPage($variables['grid']);
        $autoGrid->setContext($variables);
        $autoGrid->setTemplate($this->templates->find($result->template, $grid->definition) ?? $result->template);

        return $autoGrid;
    }

    private function getAction(string $code): ActionInterface
    {
        return $this->actions->get($code);
    }
}
