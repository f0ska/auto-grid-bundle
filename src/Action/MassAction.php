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

use F0ska\AutoGridBundle\Event\MassEvent;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\GridEntityNotFoundException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordLoader;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridBundle\Service\FormFacade;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

final class MassAction extends AbstractAction
{
    public function __construct(
        private readonly RecordLoader $recordLoader,
        private readonly FormFacade $formFacade,
        private readonly RequestStack $requestStack,
        private readonly GridEventDispatcher $events,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): ActionResult
    {
        $form = $this->formFacade->buildMassActionForm($grid);
        $form->handleRequest($this->requestStack->getCurrentRequest());
        if (!$form->isSubmitted() || !$form->isValid()) {
            throw new GridAccessDeniedException();
        }

        $code = $form->get('code')->getData();
        $ids = $this->recordLoader->findGrantedIdentifiers(
            $grid,
            array_values($form->get('ids')->getData()),
            'mass',
            $code
        );
        if ($ids === []) {
            throw new GridEntityNotFoundException();
        }
        $event = new MassEvent($code, $ids, $grid);
        $grid = $this->events->dispatch($event, MassEvent::EVENT_NAME, $code);

        return ActionResult::response(
            $grid,
            new RedirectResponse($event->getRedirectUrl() ?? $this->urlGenerator->generate($grid, 'grid'))
        );
    }
}
