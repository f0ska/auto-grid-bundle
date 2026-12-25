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

use F0ska\AutoGridBundle\Form\FilterFormBuilder;
use F0ska\AutoGridBundle\Form\GridFormFactory;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 */
final class FilterAction extends AbstractAction
{
    public function __construct(
        private readonly FilterFormBuilder $formBuilder,
        private readonly RequestStack $requestStack,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): RedirectResponse
    {
        $request = $this->requestStack->getCurrentRequest();
        $filter = [];
        foreach ($grid->fields as $name => $field) {
            if ($request?->request->has(GridFormFactory::getName($grid, FilterFormBuilder::getPrefix($field)))) {
                $form = $this->formBuilder->buildFilterForm($grid, $field)?->handleRequest($request);
                $filter[$name] = $form?->get($name)->getViewData();
            }
        }

        return new RedirectResponse($this->urlGenerator->generate($grid, 'grid', ['filter' => $filter]));
    }
}
