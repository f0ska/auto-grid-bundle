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

use BackedEnum;
use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use Stringable;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Prepares the labels and the choice values of an association or of a field with choices.
 */
final class ChoiceViewService implements ViewServiceInterface
{
    public function __construct(
        private readonly FieldValueReader $valueReader,
        private readonly FieldFormReader $fieldForms,
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator
    ) {
    }

    /**
     * @return array{value: mixed, labels: list<string>, values: list<string>}
     */
    public function prepare(object $entity, FieldDefinition $field, GridContext $grid): array
    {
        $value = $this->valueReader->read($entity, $field);
        $items = match (true) {
            $value === null => [],
            is_iterable($value) => [...$value],
            default => [$value],
        };

        $labels = $values = [];
        foreach ($items as $key => $item) {
            $choice = $field->target === null
                ? $this->findChoice($item, $field, $grid)
                : $this->describeRecord($item, $key, $field);
            if ($choice !== null) {
                [$label, $values[]] = $choice;
                $labels[] = $label instanceof TranslatableInterface
                    ? $label->trans($this->translator)
                    : $this->translator->trans((string) $label);
            }
        }

        return ['value' => $value, 'labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{mixed, string} Label and choice value.
     */
    private function describeRecord(object $record, int|string $key, FieldDefinition $field): array
    {
        $value = (string) $field->target?->identifier?->toString($record, $this->entityManager);
        $label = $field->formOptions['choice_label'] ?? $field->target?->label;

        return [
            match (true) {
                $label === null => (string) $record,
                is_string($label) => $this->propertyAccessor->getValue($record, $label),
                is_callable($label) => $label($record, $key, $value),
                default => '',
            },
            $value,
        ];
    }

    /**
     * @return array{mixed, string}|null Label and choice value, null if the value is no choice of the field.
     */
    private function findChoice(mixed $value, FieldDefinition $field, GridContext $grid): ?array
    {
        $text = match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof Stringable => (string) $value,
            default => $value,
        };
        foreach ($this->fieldForms->getChoices($field, $grid) as $choice) {
            $choiceValue = $choice->value;
            if ($choice->data === $value || (is_scalar($text) && settype($choiceValue, gettype($text)) && $choiceValue === $text)) {
                return [$choice->label, $choice->value];
            }
        }

        return null;
    }
}
