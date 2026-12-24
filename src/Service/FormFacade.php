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
use F0ska\AutoGridBundle\Builder\EntityFormBuilder;
use F0ska\AutoGridBundle\Builder\FilterFormBuilder;
use F0ska\AutoGridBundle\Builder\SearchFormBuilder;
use F0ska\AutoGridBundle\Form\FilterValueMapper;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\FormInterface;

/**
 * @internal
 */
final class FormFacade
{
    public function __construct(
        private readonly EntityFormBuilder $entityFormBuilder,
        private readonly FilterFormBuilder $filterFormBuilder,
        private readonly SearchFormBuilder $searchFormBuilder,
        private readonly FilterValueMapper $valueMapper,
        private readonly GridAccess $access
    ) {
    }

    public function buildEntityForm(object $entity, GridContext $grid): FormInterface
    {
        return $this->entityFormBuilder->buildForm($entity, $grid);
    }

    public function buildMassActionForm(GridContext $grid): FormInterface
    {
        return $this->entityFormBuilder->buildMassActionForm($grid);
    }

    public function buildExportActionForm(GridContext $grid): FormInterface
    {
        return $this->entityFormBuilder->buildExportActionForm($grid);
    }

    public function buildDeleteActionForm(GridContext $grid): FormInterface
    {
        return $this->entityFormBuilder->buildDeleteActionForm($grid);
    }

    /**
     * Returns null if the search is not configured or not allowed.
     */
    public function buildSearchForm(GridContext $grid): ?FormInterface
    {
        return $this->searchFormBuilder->buildSearchForm($grid);
    }

    /**
     * @return array<string, FormInterface> One form for every field that the user may filter, by field name.
     */
    public function buildFilterForms(GridContext $grid): array
    {
        $forms = [];
        foreach ($grid->fields as $field) {
            if ($this->access->isFilterable($grid, $field, 'filter')) {
                $form = $this->filterFormBuilder->buildSingleFieldFilterForm($field->name, $grid);
                $value = $grid->state->get('filter')[$field->name] ?? null;
                if ($value !== null && $grid->action !== 'filter' && !$form->isSubmitted()) {
                    $this->valueMapper->write($form->get($field->name), $field, $value);
                }
                $forms[$field->name] = $form;
            }
        }

        return $forms;
    }

    /**
     * Returns null if the filter is not configured or not allowed.
     */
    public function buildAdvancedFilterForm(GridContext $grid): ?FormInterface
    {
        if ($grid->definition->advancedFilter === null || !$this->access->isGranted($grid, 'advanced_filter')) {
            return null;
        }

        $form = $this->filterFormBuilder->buildAdvancedFilterForm($grid);
        foreach ($form->all() as $field) {
            $value = $grid->state->get('filter')[$field->getName()] ?? null;
            if ($value !== null && $grid->action !== 'advanced_filter' && !$form->isSubmitted()) {
                $this->valueMapper->write($field, $grid->fields[$field->getName()], $value);
            }
        }

        return $form;
    }
}
