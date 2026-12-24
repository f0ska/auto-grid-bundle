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
use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Builder\EntityBuilder;
use F0ska\AutoGridBundle\Event\DeleteEvent;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridBundle\Service\FormFacade;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

final class DeleteAction extends AbstractEntityAction
{
    public function __construct(
        EntityBuilder $entityBuilder,
        GridAccess $access,
        private readonly EntityManagerInterface $entityManager,
        private readonly GridEventDispatcher $events,
        private readonly FormFacade $formFacade,
        private readonly RequestStack $requestStack,
        private readonly GridUrlGenerator $urlGenerator
    ) {
        parent::__construct($entityBuilder, $access);
    }

    public function execute(GridContext $grid): ActionResult
    {
        $form = $this->formFacade->buildDeleteActionForm($grid);
        $form->handleRequest($this->requestStack->getCurrentRequest());
        if (!$form->isSubmitted() || !$form->isValid()) {
            throw new InvalidGridParameterException('Bad Request');
        }

        $grid = $grid->with(state: $grid->state->with(['id' => (int) $form->get('id')->getData()]));
        $entity = $this->loadEntity($grid);
        $grid = $this->events->dispatch(new DeleteEvent($entity, $grid), DeleteEvent::EVENT_NAME);

        $this->entityManager->remove($entity);
        $this->entityManager->flush();

        return ActionResult::response($grid, new RedirectResponse($this->urlGenerator->generate($grid, 'grid')));
    }

    /**
     * The submitted form names the record.
     */
    public function isIdRequired(): bool
    {
        return false;
    }
}
