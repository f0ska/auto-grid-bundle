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

use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Service\FieldDisplayService;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
final class ChoiceHelper
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly PropertyAccessorInterface $propertyAccessor,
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
            $key = $this->resolveKey($value);
            $choice = $this->getSelectedChoice($field, $grid, $key);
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
            $key = $this->resolveKey($value);
            $choice = $this->getSelectedChoice($field, $grid, $key);
            if ($choice) {
                $result[] = $choice->value;
            }
        }
        return $result;
    }

    private function resolveKey(mixed $value): mixed
    {
        if (is_object($value)) {
            if (enum_exists($value::class)) {
                return $value->value;
            }

            return $this->propertyAccessor->isReadable($value, 'id')
                ? $this->propertyAccessor->getValue($value, 'id')
                : (string) $value;
        }
        return $value;
    }

    private function getSelectedChoice(FieldDefinition $field, GridContext $grid, mixed $key): ?ChoiceView
    {
        $type = gettype($key);
        foreach ($this->fieldDisplay->get($grid)[$field->name]['choices'] ?? [] as $choice) {
            $value = $choice->value;
            settype($value, $type);
            if ($value === $key) {
                return $choice;
            }
        }
        return null;
    }
}
