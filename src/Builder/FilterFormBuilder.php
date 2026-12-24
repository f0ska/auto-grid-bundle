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
use F0ska\AutoGridBundle\Definition\FilterDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Filter\InCondition;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridBundle\Service\FieldDisplayService;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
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
        private readonly ChoiceBuilder $choiceBuilder,
        private readonly GridAccess $access,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly FieldDisplayService $fieldDisplay
    ) {
    }

    public function buildSingleFieldFilterForm(string $fieldName, GridContext $grid): FormInterface
    {
        $formName = 'filter-' . $fieldName . '-' . $grid->id;
        $builder = $this->getFilterFormBuilder($formName, 'filter', $grid);
        foreach ($grid->fields as $field) {
            if ($field->name === $fieldName && $this->access->isFilterable($grid, $field, 'filter')) {
                $this->addFilterField($builder, $grid, $field, true);
                continue;
            }
            $builder->remove($field->name);
        }
        return $builder->getForm();
    }

    public function buildAdvancedFilterForm(GridContext $grid): FormInterface
    {
        $formName = 'filter-' . $grid->id;
        $builder = $this->getFilterFormBuilder($formName, 'advanced_filter', $grid);
        foreach ($grid->fields as $field) {
            if ($this->access->isFilterable($grid, $field, 'advanced_filter')) {
                $this->addFilterField($builder, $grid, $field, false);
                continue;
            }
            $builder->remove($field->name);
        }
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
        GridContext $grid,
        FieldDefinition $field,
        bool $required
    ): void {
        $filter = $field->filter;
        if ($filter === null || $builder->has($field->name)) {
            return;
        }

        $filter = $this->useDisplayedChoices($grid, $field, $filter);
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

    /**
     * Offers the choices of a form type that the grid uses for the displayed action.
     */
    private function useDisplayedChoices(
        GridContext $grid,
        FieldDefinition $field,
        FilterDefinition $filter
    ): FilterDefinition {
        if (
            !$filter->isFormTypeGuessed
            || in_array(
                $filter->formType,
                [ChoiceType::class, EnumType::class, EntityType::class, CollectionType::class],
                true
            )
        ) {
            return $filter;
        }
        $choices = $this->fieldDisplay->get($grid)[$field->name]['choices'] ?? [];
        if ($choices === []) {
            return $filter;
        }

        $options = ['choices' => $this->choiceBuilder->buildChoicesFromChoices($choices)] + $filter->formOptions;
        if ($filter->condition === InCondition::class) {
            $options += ['multiple' => true];
        }

        return $filter->with(formType: ChoiceType::class, formOptions: $options);
    }

    private function getFormType(string $action, GridContext $grid): string
    {
        return $grid->definition->formTypes[$action] ?? FormType::class;
    }
}
