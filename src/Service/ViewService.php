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

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Builder\ChoiceBuilder;
use F0ska\AutoGridBundle\Builder\EntityFormBuilder;
use F0ska\AutoGridBundle\Builder\FilterFormBuilder;
use F0ska\AutoGridBundle\Builder\SearchFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Grid\GridMode;
use F0ska\AutoGridBundle\Model\ViewParameter;
use Symfony\Component\Form\FormInterface;

/**
 * Prepares the variable "view" of the templates.
 *
 * @internal
 */
final class ViewService
{
    public function __construct(
        private readonly EntityFormBuilder $entityFormBuilder,
        private readonly FilterFormBuilder $filterFormBuilder,
        private readonly SearchFormBuilder $searchFormBuilder,
        private readonly ConfigurationService $configuration,
        private readonly PaginationBuilder $paginationBuilder,
        private readonly FieldsetService $fieldsetService,
        private readonly FieldDisplayService $fieldDisplay,
        private readonly ChoiceBuilder $choiceBuilder,
        private readonly GridAccess $access
    ) {
    }

    /**
     * @param array{page: int, count: int, limit: int, limits: list<int>}|null $pagination
     */
    public function prepareView(GridContext $grid, ?array $pagination = null): ViewParameter
    {
        $view = new ViewParameter();
        $this->preparePage($view, $grid);
        $view->fields = $this->fieldDisplay->get($grid);
        $view->fieldset = $this->fieldsetService->build($grid);
        $view->formThemes = $grid->definition->formThemes ?? $this->configuration->getFormThemes() ?? [];
        $view->pagination = $pagination ?? $this->paginationBuilder->build($grid, 0);

        $view->filterFormViews = array_map(
            static fn(FormInterface $form) => $form->createView(),
            $this->filterFormBuilder->buildFilterForms($grid)
        );
        $view->advancedFilterFormView = $this->filterFormBuilder->buildAdvancedFilterForm($grid)?->createView();
        $view->searchFormView = $this->searchFormBuilder->buildSearchForm($grid)?->createView();
        $this->prepareSelectableActions($view, $grid);
        if ($this->access->isGranted($grid, 'delete')) {
            $view->deleteActionFormView = $this->entityFormBuilder->buildDeleteActionForm($grid)->createView();
        }

        return $view;
    }

    public function prepareErrorView(GridContext $grid): ViewParameter
    {
        $view = new ViewParameter();
        $this->preparePage($view, $grid);

        return $view;
    }

    private function preparePage(ViewParameter $view, GridContext $grid): void
    {
        $view->containerClass = $this->configuration->getFriendlyId();
        $view->chrome = array_fill_keys(
            ['title', 'grid_create', 'form_header', 'view_header', 'scroll_top'],
            $grid->mode !== GridMode::Embedded
        );
    }

    private function prepareSelectableActions(ViewParameter $view, GridContext $grid): void
    {
        if ($this->access->isGranted($grid, 'mass')) {
            $view->massActionChoices = $this->choiceBuilder->buildMassChoices($grid);
        }
        if ($view->massActionChoices !== []) {
            $view->massActionFormView = $this->entityFormBuilder->buildMassActionForm($grid)->createView();
        }

        if ($this->access->isGranted($grid, 'export')) {
            $view->exportActionChoices = $this->choiceBuilder->buildExportChoices($grid);
        }
        if ($view->exportActionChoices !== []) {
            $view->exportActionFormView = $this->entityFormBuilder->buildExportActionForm($grid)->createView();
        }
    }
}
