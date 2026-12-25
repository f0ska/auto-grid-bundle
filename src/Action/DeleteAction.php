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

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Event\DeleteEvent;
use F0ska\AutoGridBundle\Event\GridEventDispatcher;
use F0ska\AutoGridBundle\Exception\GridUserMessageException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Form\EntityFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final class DeleteAction extends AbstractEntityAction
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GridEventDispatcher $events,
        private readonly EntityFormBuilder $formBuilder,
        private readonly RequestStack $requestStack,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly TranslatorInterface $translator
    ) {
    }

    public function execute(GridContext $grid): RedirectResponse
    {
        $form = $this->formBuilder->buildDeleteActionForm($grid);
        $form->handleRequest($this->requestStack->getCurrentRequest());
        if (!$form->isSubmitted() || !$form->isValid()) {
            throw new InvalidGridParameterException('Bad Request');
        }

        $grid = $grid->with(state: $grid->state->with(['id' => $form->get('id')->getData()]));
        $entity = $this->loadEntity($grid);
        $this->events->dispatch(new DeleteEvent($entity, $grid), DeleteEvent::EVENT_NAME);

        $this->entityManager->remove($entity);
        try {
            $this->entityManager->flush();
        } catch (ForeignKeyConstraintViolationException $exception) {
            // The entity manager is closed now; the page with the error only reads.
            throw new GridUserMessageException(
                $this->translator->trans('f0ska.autogrid.error.record_in_use'),
                previous: $exception
            );
        }

        return new RedirectResponse($this->urlGenerator->generate($grid, 'grid'));
    }

    /**
     * The submitted form names the record.
     */
    public function isIdRequired(): bool
    {
        return false;
    }
}
