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

use F0ska\AutoGridBundle\Builder\GridQueryBuilder;
use F0ska\AutoGridBundle\Event\ExportEvent;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridBundle\Service\FormFacade;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

final class ExportAction extends AbstractAction
{
    public function __construct(
        private readonly GridQueryBuilder $gridQueryBuilder,
        private readonly FormFacade $formFacade,
        private readonly RequestStack $requestStack,
        private readonly GridEventDispatcher $events,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): ActionResult
    {
        $form = $this->formFacade->buildExportActionForm($grid);
        $form->handleRequest($this->requestStack->getCurrentRequest());
        if (!$form->isSubmitted() || !$form->isValid()) {
            throw new GridAccessDeniedException();
        }

        $code = $form->get('code')->getData();
        $event = new ExportEvent($code, $this->gridQueryBuilder->buildGenericParts($grid), $grid);
        $grid = $this->events->dispatch($event, ExportEvent::EVENT_NAME, $code);

        return ActionResult::response(
            $grid,
            new RedirectResponse($event->getRedirectUrl() ?? $this->urlGenerator->generate($grid, 'grid'))
        );
    }
}
