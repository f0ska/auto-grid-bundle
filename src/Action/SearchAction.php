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

use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Form\SearchFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 */
final class SearchAction extends AbstractAction
{
    public function __construct(
        private readonly SearchFormBuilder $formBuilder,
        private readonly RequestStack $requestStack,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): RedirectResponse
    {
        $form = $this->formBuilder->buildSearchForm($grid) ?? throw new GridAccessDeniedException(
            'Not Allowed: search form is not available'
        );
        $form->handleRequest($this->requestStack->getCurrentRequest());

        if (!$form->isSubmitted()) {
            throw new InvalidGridParameterException('Invalid request parameter: invalid search form submission');
        }
        if (!$form->isValid()) {
            throw new InvalidGridParameterException($this->getFirstFormErrorMessage($form));
        }

        $term = trim((string) $form->get('term')->getData());
        $search = $term === '' ? null : ['term' => $term];
        if ($search !== null && $form->has('fields')) {
            $search['fields'] = array_values($form->get('fields')->getData());
        }

        // The new search replaces the present one: without chosen fields it uses all.
        $grid = $grid->with(state: $grid->state->with(['search' => null]));

        return new RedirectResponse(
            $this->urlGenerator->generate($grid, 'grid', ['search' => $search, 'page' => null])
        );
    }

    private function getFirstFormErrorMessage(FormInterface $form): string
    {
        $error = $form->getErrors(true)->current();

        return $error instanceof FormError
            ? $error->getMessage()
            : 'Invalid request parameter: invalid search form submission';
    }
}
