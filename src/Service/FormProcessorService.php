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
use F0ska\AutoGridBundle\Action\ActionTemplate;
use F0ska\AutoGridBundle\Action\GridEventDispatcher;
use F0ska\AutoGridBundle\Action\SaveRedirect;
use F0ska\AutoGridBundle\Builder\EntityFormBuilder;
use F0ska\AutoGridBundle\Event\SaveEvent;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the form of a record and saves the record with the submitted form.
 *
 * @internal
 */
final class FormProcessorService
{
    public function __construct(
        private readonly EntityFormBuilder $formBuilder,
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $entityManager,
        private readonly GridEventDispatcher $events,
        private readonly FieldDisplayService $fieldDisplay,
        private readonly SaveRedirect $saveRedirect
    ) {
    }

    public function process(object $entity, GridContext $grid): Response|ActionTemplate
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request?->isMethod('POST')) {
            // The page shows the whole lists: loaded first, they save a query for every associated record in the form.
            $this->fieldDisplay->get($grid);
        }
        $form = $this->formBuilder->buildForm($entity, $grid);
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return new ActionTemplate('action.form', ['entity' => $entity, 'form' => $form->createView()]);
        }

        $this->events->dispatch(new SaveEvent($entity, $form, $grid), SaveEvent::EVENT_NAME);
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return $this->saveRedirect->create($grid, $entity, $form->getExtraData()['redirect'] ?? null);
    }
}
