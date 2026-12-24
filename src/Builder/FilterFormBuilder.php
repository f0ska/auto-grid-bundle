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

namespace F0ska\AutoGridBundle\Builder;

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Form\FilterValueMapper;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

/**
 * @internal
 */
final class FilterFormBuilder
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly GridAccess $access,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly FilterValueMapper $valueMapper
    ) {
    }

    /**
     * @return array<string, FormInterface> One form for every field that the user may filter, by field name.
     */
    public function buildFilterForms(GridContext $grid): array
    {
        $forms = [];
        foreach ($grid->fields as $field) {
            if ($this->access->isFilterable($grid, $field, 'filter')) {
                $form = $this->buildSingleFieldFilterForm($field, $grid);
                $value = $grid->state->get('filter')[$field->name] ?? null;
                if ($value !== null && $grid->action !== 'filter') {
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

        $builder = $this->getFilterFormBuilder('filter-' . $grid->id, 'advanced_filter', $grid);
        foreach ($grid->fields as $field) {
            if ($this->access->isFilterable($grid, $field, 'advanced_filter')) {
                $this->addFilterField($builder, $field, false);
                continue;
            }
            $builder->remove($field->name);
        }
        $form = $builder->getForm();
        foreach ($form->all() as $field) {
            $value = $grid->state->get('filter')[$field->getName()] ?? null;
            if ($value !== null && $grid->action !== 'advanced_filter') {
                $this->valueMapper->write($field, $grid->fields[$field->getName()], $value);
            }
        }

        return $form;
    }

    private function buildSingleFieldFilterForm(FieldDefinition $field, GridContext $grid): FormInterface
    {
        $builder = $this->getFilterFormBuilder('filter-' . $field->name . '-' . $grid->id, 'filter', $grid);
        foreach (array_diff_key($grid->fields, [$field->name => true]) as $other) {
            $builder->remove($other->name);
        }
        $this->addFilterField($builder, $field, true);

        return $builder->getForm();
    }

    private function getFilterFormBuilder(
        string $formName,
        string $action,
        GridContext $grid
    ): FormBuilderInterface {
        $builder = $this->formFactory->createNamedBuilder(
            $formName,
            $this->getFormType($action, $grid),
            null,
            ['attr' => ['id' => $formName . uniqid('-'), 'data-turbo' => 'false']]
        );
        $builder->setMethod('POST');
        $builder->setAction($this->urlGenerator->generate($grid, $action));
        return $builder;
    }

    private function addFilterField(
        FormBuilderInterface $builder,
        FieldDefinition $field,
        bool $required
    ): void {
        $filter = $field->filter;
        if ($filter === null || $builder->has($field->name)) {
            return;
        }

        $options = $filter->formOptions + ['label' => $field->label];
        if ($filter->expandWhenRequired) {
            $options['expanded'] = $required;
        }
        if (isset($options['entry_type'])) {
            $options['entry_options'] = ($options['entry_options'] ?? []) + ['required' => $required];
            $options += ['required' => false];
        }

        $builder->add($field->name, $filter->formType, $options + ['required' => $required]);
    }

    private function getFormType(string $action, GridContext $grid): string
    {
        return $grid->definition->formTypes[$action] ?? FormType::class;
    }
}
