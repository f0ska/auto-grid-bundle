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

use F0ska\AutoGridBundle\Attribute\Entity\ExportAction as ExportAttribute;
use F0ska\AutoGridBundle\Event\ExportEvent;
use F0ska\AutoGridBundle\Event\GridEventDispatcher;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Form\EntityFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Grid\GridState;
use F0ska\AutoGridBundle\Query\GridQueryFactory;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 */
final class ExportAction extends AbstractAction
{
    public function __construct(
        private readonly GridQueryFactory $queryFactory,
        private readonly EntityFormBuilder $formBuilder,
        private readonly RequestStack $requestStack,
        private readonly GridEventDispatcher $events,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): RedirectResponse
    {
        $form = $this->formBuilder->buildExportActionForm($grid) ?? throw new GridAccessDeniedException();
        $form->handleRequest($this->requestStack->getCurrentRequest());
        if (!$form->isSubmitted() || !$form->isValid()) {
            throw new GridAccessDeniedException();
        }

        $code = $form->get('code')->getData();
        $isFull = array_any(
            $grid->definition->exportActions,
            static fn(ExportAttribute $action): bool => $action->code === $code && $action->full
        );
        $builder = $this->queryFactory->createBuilder($isFull ? $grid->with(state: new GridState()) : $grid);
        $event = new ExportEvent($code, $builder, $grid);
        $this->events->dispatch($event, ExportEvent::EVENT_NAME, $code);

        return new RedirectResponse($event->getRedirectUrl() ?? $this->urlGenerator->generate($grid, 'grid'));
    }
}
