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

namespace F0ska\AutoGridBundle\Form;

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;

/**
 * Builds the filter forms, which show the filter of the state on every page and read a new one in their action.
 *
 * @internal
 */
final class FilterFormBuilder
{
    public function __construct(
        private readonly GridFormFactory $forms,
        private readonly GridAccess $access
    ) {
    }

    /**
     * Returns the form for one field, null if the user may not filter by it.
     */
    public function buildFilterForm(GridContext $grid, FieldDefinition $field): ?FormInterface
    {
        if (!$this->access->isFilterable($grid, $field, 'filter')) {
            return null;
        }

        $builder = $this->forms->createBuilder($grid, 'filter', self::getPrefix($field));
        foreach (array_diff_key($grid->fields, [$field->name => true]) as $other) {
            $builder->remove($other->name);
        }
        $this->addFilterField($builder, $grid, $field, 'filter');

        return $this->showFilter($builder->getForm(), $grid);
    }

    /**
     * Returns null if the filter is not configured or not allowed.
     */
    public function buildAdvancedFilterForm(GridContext $grid): ?FormInterface
    {
        if ($grid->definition->advancedFilter === null || !$this->access->isGranted($grid, 'advanced_filter')) {
            return null;
        }

        $builder = $this->forms->createBuilder($grid, 'advanced_filter', 'filter');
        foreach ($grid->fields as $field) {
            if ($this->access->isFilterable($grid, $field, 'advanced_filter')) {
                $this->addFilterField($builder, $grid, $field, 'advanced_filter');
                continue;
            }
            $builder->remove($field->name);
        }

        return $this->showFilter($builder->getForm(), $grid);
    }

    /**
     * Builds a filter form with one association in search mode, whose choices match the term.
     *
     * Returns null if the user may not use the filter or the field.
     *
     * @param string $action "filter" or "advanced_filter".
     */
    public function buildSearchForm(
        GridContext $grid,
        FieldDefinition $field,
        string $action,
        string $term
    ): ?FormInterface {
        if (!$this->access->isFilterable($grid, $field, $action)) {
            return null;
        }
        $builder = $this->forms->createFieldBuilder();
        $this->addFilterField($builder, $grid, $field, $action, $term);

        return $builder->getForm();
    }

    public static function getPrefix(FieldDefinition $field): string
    {
        return 'filter-' . $field->name;
    }

    private function showFilter(FormInterface $form, GridContext $grid): FormInterface
    {
        if (in_array($grid->action, ['filter', 'advanced_filter'], true)) {
            return $form;
        }
        foreach ($form as $name => $field) {
            $value = $grid->state->get('filter')[$name] ?? null;
            if ($value !== null) {
                $field->submit($field->getConfig()->getOption('multiple') ? (array) $value : $value);
            }
        }

        return $form;
    }

    private function addFilterField(
        FormBuilderInterface $builder,
        GridContext $grid,
        FieldDefinition $field,
        string $action,
        ?string $term = null
    ): void {
        $filter = $field->filter;
        if ($filter === null || $builder->has($field->name)) {
            return;
        }
        $options = $filter->formOptions;
        // The form of one field has no use without a value.
        $required = $action === 'filter';
        if ($filter->expandWhenRequired) {
            $options['expanded'] = $required;
        }
        if (isset($options['entry_type'])) {
            $options['entry_options'] = ($options['entry_options'] ?? []) + ['required' => $required];
            $options += ['required' => false];
        }
        $options += ['required' => $required];
        $this->forms->addField($builder, $grid, $field, $action, $filter->formType, $options, $term);
    }
}
