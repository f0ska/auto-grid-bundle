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

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Chooses the page to show after a record was saved.
 */
final class SaveRedirect
{
    public function __construct(
        private readonly GridAccess $access,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly PropertyAccessorInterface $propertyAccessor
    ) {
    }

    /**
     * Redirects to the first allowed action: the submitted one, the one of the state, the configured one, a bundled one.
     *
     * @param mixed $submittedAction Action code from the submitted form, if there is one.
     */
    public function create(GridContext $grid, object $entity, mixed $submittedAction = null): RedirectResponse
    {
        $actions = [
            $submittedAction,
            $grid->state->get('redirect'),
            $grid->definition->redirectOnSubmit,
            'view',
            'grid',
            'edit',
            'create',
        ];
        foreach ($actions as $action) {
            if (is_string($action) && $action !== '' && $this->access->isRequestGranted($grid, $action)) {
                $id = $this->propertyAccessor->getValue($entity, $grid->definition->identifier->property);

                return new RedirectResponse($this->urlGenerator->generate($grid, $action, ['id' => $id]));
            }
        }

        throw new RuntimeException('No allowed redirect target found after form submit.');
    }
}
