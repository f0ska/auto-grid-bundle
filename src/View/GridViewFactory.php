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

namespace F0ska\AutoGridBundle\View;

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\BundleConfiguration;
use F0ska\AutoGridBundle\Definition\ButtonDisplay;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Form\EntityFormBuilder;
use F0ska\AutoGridBundle\Form\FilterFormBuilder;
use F0ska\AutoGridBundle\Form\SearchFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Grid\GridMode;

/**
 * Takes the display decisions of a page and builds only the forms that the page shows.
 *
 * @internal
 */
final class GridViewFactory
{
    public function __construct(
        private readonly BundleConfiguration $configuration,
        private readonly TemplateResolver $templates,
        private readonly FieldViewFactory $fieldViews,
        private readonly EntityFormBuilder $formBuilder,
        private readonly FilterFormBuilder $filterFormBuilder,
        private readonly SearchFormBuilder $searchFormBuilder,
        private readonly GridAccess $access
    ) {
    }

    /**
     * Creates the view of a page without records, such as the error page.
     */
    public function createPage(GridContext $grid, mixed ...$values): GridView
    {
        return new GridView(...$values + [
            'theme' => $this->templates->getTheme(),
            'formThemes' => $this->templates->getFormThemes($grid->definition),
            'containerClass' => $this->configuration->getFriendlyId(),
            'isEmbedded' => $grid->mode === GridMode::Embedded,
        ]);
    }

    /**
     * Creates the view of a page that shows a record or its form.
     */
    public function createRecordPage(GridContext $grid): GridView
    {
        $isForm = in_array($grid->action, ['create', 'edit'], true);
        $fields = $this->getVisibleFields($grid, $isForm ? $grid->action : 'view');
        $fieldsets = [];
        $names = array_keys($fields);
        foreach ($grid->definition->fieldsets as $fieldset) {
            $fieldsetNames = array_values(array_intersect($fieldset->fields, $names));
            if ($fieldsetNames !== []) {
                $fieldsets[] = $fieldset->with(fields: $fieldsetNames);
            }
        }
        // The page around an embedded grid has the header.
        $buttons = $this->getButtons(
            $grid,
            static fn(ButtonDisplay $button): ?bool => $grid->mode === GridMode::Embedded ? false : match ($grid->action) {
                'create' => $button->inCreate,
                'edit' => $button->inEdit,
                'view' => $button->inView,
                default => $button->inView ?? $button->inEdit,
            }
        );

        return $this->createPage(
            $grid,
            fields: $isForm ? [] : array_map(
                fn(FieldDefinition $field): FieldView => $this->fieldViews->create($field, $grid),
                $fields
            ),
            fieldsets: $fieldsets,
            otherFields: array_values(array_diff($names, ...array_column($fieldsets, 'fields'))),
            buttons: $buttons,
            deleteForm: $buttons['delete'] ?? false
                ? $this->formBuilder->buildDeleteActionForm($grid)->createView()
                : null
        );
    }

    /**
     * Creates the view of a page that lists records.
     */
    public function createGridPage(GridContext $grid, Pagination $pagination): GridView
    {
        $definition = $grid->definition;
        $isFiltered = $grid->state->has('filter');
        $fields = [];
        foreach ($this->getVisibleFields($grid, 'grid') as $name => $field) {
            $fields[$name] = $this->fieldViews->create(
                $field,
                $grid,
                isSortable: $this->access->isSortable($grid, $field),
                order: $grid->state->get('order')[$name] ?? null,
                filterForm: $this->filterFormBuilder->buildFilterForm($grid, $field)?->createView(),
                isFiltered: isset($grid->state->get('filter')[$name])
            );
        }
        $massForm = $this->formBuilder->buildMassActionForm($grid)?->createView();
        $exportForm = $pagination->count > 0 ? $this->formBuilder->buildExportActionForm($grid)?->createView() : null;
        $advancedFilterForm = $this->filterFormBuilder->buildAdvancedFilterForm($grid)?->createView();
        $display = $definition->advancedFilter->display ?? 'modal';
        $buttons = $this->getButtons($grid, static fn(ButtonDisplay $button): ?bool => $button->inGrid) + [
            'clear_filter' => $isFiltered && $display === 'modal' && $this->access->isGranted($grid, 'filter'),
            'advanced_filter' => $advancedFilterForm !== null && $display === 'modal',
            'export' => $exportForm !== null,
            'create' => $grid->mode !== GridMode::Embedded && $this->access->isGranted($grid, 'create'),
        ];
        $hasActionColumn = $definition->hasCustomAction || in_array(true, $buttons, true);

        return $this->createPage(
            $grid,
            fields: $fields,
            buttons: $buttons,
            deleteForm: $buttons['delete'] ?? false
                ? $this->formBuilder->buildDeleteActionForm($grid)->createView()
                : null,
            pagination: $pagination,
            columnCount: count($fields) + ($massForm === null ? 0 : 1) + ($hasActionColumn ? 1 : 0),
            hasActionColumn: $hasActionColumn,
            massForm: $massForm,
            exportForm: $exportForm,
            searchForm: $this->searchFormBuilder->buildSearchForm($grid)?->createView(),
            advancedFilterForm: $advancedFilterForm,
            advancedFilterDisplay: $display,
            isAdvancedFilterOpen: $isFiltered || !($definition->advancedFilter->collapsed ?? true)
        );
    }

    /**
     * @return array<string, FieldDefinition>
     */
    private function getVisibleFields(GridContext $grid, string $action): array
    {
        return array_filter(
            $grid->fields,
            fn(FieldDefinition $field): bool => $this->access->isFieldGranted($grid, $field, $action)
        );
    }

    /**
     * @param callable(ButtonDisplay): ?bool $isShown
     *
     * @return array<string, bool>
     */
    private function getButtons(GridContext $grid, callable $isShown): array
    {
        $buttons = [];
        foreach ($grid->definition->buttons as $action => $button) {
            $buttons[$action] = $isShown($button) && $this->access->isGranted($grid, $action);
        }

        return $buttons;
    }
}
