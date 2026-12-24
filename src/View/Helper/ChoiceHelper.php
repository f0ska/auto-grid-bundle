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

namespace F0ska\AutoGridBundle\View\Helper;

use BackedEnum;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Service\FieldDisplayService;
use Stringable;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final class ChoiceHelper
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly FieldDisplayService $fieldDisplay
    ) {
    }

    public function getLabels(mixed $values, FieldDefinition $field, GridContext $grid): array
    {
        if ($values === null) {
            return [];
        }
        if (!is_iterable($values)) {
            $values = [$values];
        }
        if (empty($values)) {
            return [];
        }
        $result = [];
        foreach ($values as $value) {
            $choice = $this->getSelectedChoice($field, $grid, $value);
            if ($choice) {
                $label = $choice->label;
                if ($label instanceof TranslatableInterface) {
                    $label = $label->trans($this->translator);
                } elseif (is_string($label)) {
                    $label = $this->translator->trans($label);
                }
                $result[] = $label;
            }
        }
        return $result;
    }

    public function getValues(mixed $values, FieldDefinition $field, GridContext $grid): array
    {
        if ($values === null) {
            return [];
        }
        if (!is_iterable($values)) {
            $values = [$values];
        }
        $result = [];
        foreach ($values as $value) {
            $choice = $this->getSelectedChoice($field, $grid, $value);
            if ($choice) {
                $result[] = $choice->value;
            }
        }
        return $result;
    }

    private function getSelectedChoice(FieldDefinition $field, GridContext $grid, mixed $value): ?ChoiceView
    {
        $choices = $this->fieldDisplay->get($grid)[$field->name]['choices'] ?? [];
        if (is_object($value)) {
            foreach ($choices as $choice) {
                if ($choice->data === $value) {
                    return $choice;
                }
            }
            if ($value instanceof BackedEnum) {
                $value = $value->value;
            } elseif ($value instanceof Stringable) {
                $value = (string) $value;
            } else {
                return null;
            }
        }

        $type = gettype($value);
        foreach ($choices as $choice) {
            $choiceValue = $choice->value;
            settype($choiceValue, $type);
            if ($choiceValue === $value) {
                return $choice;
            }
        }

        return null;
    }
}
