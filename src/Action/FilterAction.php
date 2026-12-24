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

use F0ska\AutoGridBundle\Builder\FilterFormBuilder;
use F0ska\AutoGridBundle\Form\FilterValueMapper;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

final class FilterAction extends AbstractAction
{
    public function __construct(
        private readonly FilterFormBuilder $formBuilder,
        private readonly FilterValueMapper $valueMapper,
        private readonly RequestStack $requestStack,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): RedirectResponse
    {
        $filter = [];
        $request = $this->requestStack->getCurrentRequest();
        foreach ($this->formBuilder->buildFilterForms($grid) as $fieldName => $form) {
            $form->handleRequest($request);
            if ($form->isSubmitted()) {
                $filter[$fieldName] = $this->valueMapper->read($form->get($fieldName));
            }
        }

        return new RedirectResponse($this->urlGenerator->generate($grid, 'grid', ['filter' => $filter]));
    }
}
