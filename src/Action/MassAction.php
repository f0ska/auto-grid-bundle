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

use F0ska\AutoGridBundle\Event\GridEventDispatcher;
use F0ska\AutoGridBundle\Event\MassEvent;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Form\EntityFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordLoader;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 */
final class MassAction extends AbstractAction
{
    public function __construct(
        private readonly RecordLoader $recordLoader,
        private readonly EntityFormBuilder $formBuilder,
        private readonly RequestStack $requestStack,
        private readonly GridEventDispatcher $events,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): RedirectResponse
    {
        $form = $this->formBuilder->buildMassActionForm($grid) ?? throw new GridAccessDeniedException();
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
            throw new GridAccessDeniedException(
                'The action is not available for any of the selected records.'
            );
        }
        $event = new MassEvent($code, $ids, $grid);
        $this->events->dispatch($event, MassEvent::EVENT_NAME, $code);

        return new RedirectResponse($event->getRedirectUrl() ?? $this->urlGenerator->generate($grid, 'grid'));
    }
}
