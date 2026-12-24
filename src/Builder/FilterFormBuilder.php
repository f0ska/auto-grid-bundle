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

use F0ska\AutoGridBundle\Condition\InCondition;
use F0ska\AutoGridBundle\Definition\FilterDefinition;
use F0ska\AutoGridBundle\Model\FieldParameter;
use F0ska\AutoGridBundle\Model\Parameters;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

class FilterFormBuilder
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly ChoiceBuilder $choiceBuilder
    ) {
    }

    public function buildSingleFieldFilterForm(string $fieldName, Parameters $parameters): FormInterface
    {
        $formName = 'filter-' . $fieldName . '-' . $parameters->agId;
        $builder = $this->getFilterFormBuilder($formName, 'filter', $parameters);
        foreach ($parameters->fields as $field) {
            if ($field->name === $fieldName && $field->canFilter) {
                $this->addFilterField($builder, $field, true);
                continue;
            }
            if ($builder->has($field->name)) {
                $builder->remove($field->name);
            }
        }
        return $builder->getForm();
    }

    public function buildAdvancedFilterForm(Parameters $parameters): FormInterface
    {
        $formName = 'filter-' . $parameters->agId;
        $builder = $this->getFilterFormBuilder($formName, 'advanced_filter', $parameters);
        foreach ($parameters->fields as $field) {
            if ($field->canFilter) {
                $this->addFilterField($builder, $field, false);
                continue;
            }
            if ($builder->has($field->name)) {
                $builder->remove($field->name);
            }
        }
        return $builder->getForm();
    }

    private function getFilterFormBuilder(
        string $formName,
        string $action,
        Parameters $parameters
    ): FormBuilderInterface {
        $builder = $this->formFactory->createNamedBuilder(
            $formName,
            $this->getFormType($action, $parameters),
            null,
            ['attr' => ['id' => $formName . uniqid('-'), 'data-turbo' => 'false']]
        );
        $builder->setMethod('POST');
        $builder->setAction($parameters->actionUrl($action));
        return $builder;
    }

    private function addFilterField(FormBuilderInterface $builder, FieldParameter $field, bool $required): void
    {
        $filter = $field->definition->filter;
        if ($filter === null || $builder->has($field->name)) {
            return;
        }

        $filter = $this->useDisplayedChoices($field, $filter);
        $options = $filter->formOptions + ['label' => $field->definition->label];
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
    private function useDisplayedChoices(FieldParameter $field, FilterDefinition $filter): FilterDefinition
    {
        $choices = $field->view['choices'] ?? null;
        if (
            !$choices
            || !$filter->isFormTypeGuessed
            || in_array(
                $filter->formType,
                [ChoiceType::class, EnumType::class, EntityType::class, CollectionType::class],
                true
            )
        ) {
            return $filter;
        }

        $options = ['choices' => $this->choiceBuilder->buildChoicesFromChoices($choices)] + $filter->formOptions;
        if ($filter->condition === InCondition::class) {
            $options += ['multiple' => true];
        }

        return $filter->with(formType: ChoiceType::class, formOptions: $options);
    }

    private function getFormType(string $action, Parameters $parameters): string
    {
        return $parameters->definition->formTypes[$action] ?? FormType::class;
    }
}
