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

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Event\GridEventDispatcher;
use F0ska\AutoGridBundle\Event\SaveEvent;
use F0ska\AutoGridBundle\Form\EntityFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the form of a record and saves the submitted one.
 *
 * @internal
 */
final class EntityFormHandler
{
    public function __construct(
        private readonly EntityFormBuilder $formBuilder,
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $entityManager,
        private readonly GridEventDispatcher $events,
        private readonly SaveRedirect $saveRedirect
    ) {
    }

    public function handle(object $entity, GridContext $grid): Response|ActionTemplate
    {
        $form = $this->formBuilder->buildForm($entity, $grid);
        $form->handleRequest($this->requestStack->getCurrentRequest());
        if (!$form->isSubmitted() || !$form->isValid()) {
            return new ActionTemplate('action.form', ['entity' => $entity, 'form' => $form->createView()]);
        }

        $this->events->dispatch(new SaveEvent($entity, $form, $grid), SaveEvent::EVENT_NAME);
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return $this->saveRedirect->create($grid, $entity, $form->getExtraData()['redirect'] ?? null);
    }
}
