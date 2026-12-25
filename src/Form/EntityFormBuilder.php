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
use F0ska\AutoGridBundle\Attribute\Entity\ExportAction;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Builds the form of a record and the forms that choose records for an action.
 *
 * @internal
 */
final class EntityFormBuilder
{
    public function __construct(
        private readonly GridFormFactory $forms,
        private readonly GridAccess $access
    ) {
    }

    public function buildForm(object $entity, GridContext $grid): FormInterface
    {
        $builder = $this->forms->createBuilder($grid, $grid->action, 'form', $entity);
        foreach ($grid->fields as $field) {
            if (
                !$this->access->isFieldGranted($grid, $field, $grid->action)
                || $this->access->isFixed($grid, $field)
            ) {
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
            if ($field->name === $grid->definition->identifier->property) {
                $builder->remove($field->name);
                continue;
            }
            if ($field->editable && !$builder->has($field->name)) {
                $this->addField($builder, $field);
            }
        }

        return $builder->getForm();
    }

    /**
     * Returns null if the user may choose no mass action.
     */
    public function buildMassActionForm(GridContext $grid): ?FormInterface
    {
        return $this->createSelectionBuilder($grid, 'mass', $grid->definition->massActions)
            ?->add('ids', CollectionType::class, [
                'entry_options' => ['constraints' => [new NotBlank()], 'trim' => false],
                'allow_add' => true,
            ])
            ->getForm();
    }

    /**
     * Returns null if the user may choose no export.
     */
    public function buildExportActionForm(GridContext $grid): ?FormInterface
    {
        return $this->createSelectionBuilder($grid, 'export', $grid->definition->exportActions)?->getForm();
    }

    public function buildDeleteActionForm(GridContext $grid): FormInterface
    {
        return $this->forms->createBuilder($grid, 'delete', 'delete')
            ->add('id', HiddenType::class, ['constraints' => [new NotBlank()], 'trim' => false])
            ->getForm();
    }

    private function addField(FormBuilderInterface $builder, FieldDefinition $field): void
    {
        $builder->add($field->name, $field->formType, $field->formOptions + ['label' => $field->label]);
    }

    /**
     * @param array<string, MassAction|ExportAction> $actions
     */
    private function createSelectionBuilder(GridContext $grid, string $action, array $actions): ?FormBuilderInterface
    {
        $choices = [];
        foreach ($this->access->isGranted($grid, $action) ? $actions : [] as $selectable) {
            if ($this->access->isSelectable($selectable)) {
                $choices[$selectable->name] = $selectable->code;
            }
        }

        return $choices === []
            ? null
            : $this->forms->createBuilder($grid, $action, $action)
                ->add('code', ChoiceType::class, ['choices' => $choices, 'constraints' => [new NotBlank()]]);
    }
}
