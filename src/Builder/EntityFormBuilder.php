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
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Type;

/**
 * @internal
 */
final class EntityFormBuilder
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly ChoiceBuilder $choiceBuilder,
        private readonly GridAccess $access,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function buildForm(object $entity, GridContext $grid): FormInterface
    {
        $formName = 'form-' . $grid->id;
        $action = $grid->action;
        $builder = $this->formFactory->createNamedBuilder(
            $formName,
            $this->getFormType($action, $grid),
            $entity,
            ['attr' => ['id' => $formName, 'data-turbo' => 'false']]
        );
        $builder->setMethod('POST');
        $builder->setAction($this->urlGenerator->generate($grid, $action));

        $this->addFields($builder, $action, $grid, true);

        return $builder->getForm();
    }

    public function buildDisplayForm(GridContext $grid): FormInterface
    {
        $action = $grid->action;
        $builder = $this->formFactory->createBuilder(
            $this->getFormType($action, $grid),
        );
        $this->addFields($builder, $action, $grid, false);
        return $builder->getForm();
    }

    public function buildMassActionForm(GridContext $grid): FormInterface
    {
        $formName = 'mass-' . $grid->id;
        $builder = $this->formFactory->createNamedBuilder(
            $formName,
            $this->getFormType('mass', $grid),
            null,
            ['attr' => ['id' => $formName . uniqid('-'), 'data-turbo' => 'false']]
        );
        $builder->setMethod('POST');
        $builder->setAction($this->urlGenerator->generate($grid, 'mass'));

        $builder->add(
            'code',
            ChoiceType::class,
            ['choices' => $this->choiceBuilder->buildMassChoices($grid), 'constraints' => [new NotBlank()]]
        );

        $builder->add(
            'ids',
            CollectionType::class,
            [
                'entry_options' => ['constraints' => [new NotBlank(), new Type(type: 'digit'), new Positive()]],
                'allow_add' => true,
            ]
        );

        return $builder->getForm();
    }

    public function buildExportActionForm(GridContext $grid): FormInterface
    {
        $formName = 'export-' . $grid->id;
        $builder = $this->formFactory->createNamedBuilder(
            $formName,
            $this->getFormType('export', $grid),
            null,
            ['attr' => ['id' => $formName . uniqid('-'), 'data-turbo' => 'false']]
        );
        $builder->setMethod('POST');
        $builder->setAction($this->urlGenerator->generate($grid, 'export'));

        $builder->add(
            'code',
            ChoiceType::class,
            ['choices' => $this->choiceBuilder->buildExportChoices($grid), 'constraints' => [new NotBlank()]]
        );

        return $builder->getForm();
    }

    public function buildDeleteActionForm(GridContext $grid): FormInterface
    {
        $formName = 'delete-' . $grid->id;
        $builder = $this->formFactory->createNamedBuilder(
            $formName,
            $this->getFormType('delete', $grid),
            null,
            ['attr' => ['id' => $formName . uniqid('-'), 'data-turbo' => 'false']]
        );
        $builder->setMethod('POST');
        $builder->setAction($this->urlGenerator->generate($grid, 'delete'));

        $builder->add(
            'id',
            HiddenType::class,
            ['constraints' => [new NotBlank(), new Type(type: 'digit'), new Positive()]]
        );

        return $builder->getForm();
    }

    private function addFields(
        FormBuilderInterface $builder,
        string $action,
        GridContext $grid,
        bool $isTrueForm
    ): void {
        foreach ($grid->fields as $field) {
            if ($isTrueForm) {
                if (!$this->access->isFieldGranted($grid, $field, $action) || $this->access->isFixed($grid, $field)) {
                    // A form type of the application may have added the field.
                    $builder->remove($field->name);
                    continue;
                }
                if (
                    !empty($field->associationMapping->mappedBy)
                    || $field->kind === FieldKind::AssociatedSubfield
                ) {
                    continue;
                }
                if ($field->kind === FieldKind::Scalar && $field->fieldMapping?->id) {
                    $builder->remove($field->name);
                    continue;
                }
            }
            if (!$builder->has($field->name) && $this->access->isEditable($grid, $field)) {
                $this->addField($builder, $field);
            }
        }
    }

    private function addField(FormBuilderInterface $builder, FieldDefinition $field): void
    {
        $options = $field->formOptions;
        $options['label'] ??= $field->label;
        $builder->add($field->name, $field->formType, $options);
    }

    private function getFormType(string $action, GridContext $grid): string
    {
        return $grid->definition->formTypes[$action] ?? FormType::class;
    }
}
