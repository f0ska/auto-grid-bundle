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

namespace F0ska\AutoGridBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Action\GridEventDispatcher;
use F0ska\AutoGridBundle\Event\SaveEvent;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Model\FormProcessResult;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Saves a record with the submitted form.
 *
 * @internal
 */
final class FormProcessorService
{
    public function __construct(
        private readonly FormFacade $formFacade,
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $entityManager,
        private readonly GridEventDispatcher $events,
        private readonly FieldDisplayService $fieldDisplay
    ) {
    }

    public function process(object $entity, GridContext $grid): FormProcessResult
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request?->isMethod('POST')) {
            // The page shows the whole lists: loaded first, they save a query for every associated record in the form.
            $this->fieldDisplay->get($grid);
        }
        $form = $this->formFacade->buildEntityForm($entity, $grid);
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return new FormProcessResult(false, $form, $grid);
        }

        $grid = $this->events->dispatch(new SaveEvent($entity, $form, $grid), SaveEvent::EVENT_NAME);
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return new FormProcessResult(true, $form, $grid);
    }
}
