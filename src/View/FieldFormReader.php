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

use ArrayObject;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormRegistryInterface;
use WeakMap;

/**
 * Reads from the form of a field what its value needs to be displayed: labels of choices and the currency.
 *
 * @internal
 */
final class FieldFormReader
{
    /** @var WeakMap<GridContext, ArrayObject<string, list<ChoiceView>>> Choices by field name. */
    private WeakMap $choices;

    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly FormRegistryInterface $formRegistry
    ) {
        $this->choices = new WeakMap();
    }

    public function hasChoices(FieldDefinition $field): bool
    {
        return $this->hasOption($field, 'choices');
    }

    /**
     * @return list<ChoiceView>
     */
    public function getChoices(FieldDefinition $field, GridContext $grid): array
    {
        if (!$this->hasChoices($field)) {
            return [];
        }
        $choices = $this->choices[$grid] ??= new ArrayObject();

        return $choices[$field->name] ??= iterator_to_array(
            $this->flatten($this->readVariable($field, 'choices')),
            false
        );
    }

    /**
     * @return array{string, string} Texts before and after an amount of money, otherwise empty.
     */
    public function getMoneyTexts(FieldDefinition $field): array
    {
        return $this->hasOption($field, 'currency')
            ? explode('{{ widget }}', $this->readVariable($field, 'money_pattern'), 2) + ['', '']
            : ['', ''];
    }

    private function hasOption(FieldDefinition $field, string $option): bool
    {
        return $field->formType !== null
            && $field->kind !== FieldKind::Association
            && $this->formRegistry->getType($field->formType)->getOptionsResolver()->isDefined($option);
    }

    private function readVariable(FieldDefinition $field, string $name): mixed
    {
        return $this->formFactory->create((string) $field->formType, null, $field->formOptions)->createView()->vars[$name];
    }

    /**
     * @param iterable<ChoiceView|ChoiceGroupView> $choices
     *
     * @return iterable<ChoiceView>
     */
    private function flatten(iterable $choices): iterable
    {
        foreach ($choices as $choice) {
            if ($choice instanceof ChoiceGroupView) {
                yield from $this->flatten($choice);
            } else {
                yield $choice;
            }
        }
    }
}
