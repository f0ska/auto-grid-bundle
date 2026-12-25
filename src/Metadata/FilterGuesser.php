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

namespace F0ska\AutoGridBundle\Metadata;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\FieldMapping;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\BundleConfiguration;
use F0ska\AutoGridBundle\Definition\FilterDefinition;
use F0ska\AutoGridBundle\Query\Filter\AssociationCondition;
use F0ska\AutoGridBundle\Query\Filter\ContainsCondition;
use F0ska\AutoGridBundle\Query\Filter\ExactCondition;
use F0ska\AutoGridBundle\Query\Filter\InCondition;
use F0ska\AutoGridBundle\Query\Filter\RangeCondition;
use F0ska\AutoGridBundle\Query\Filter\StartsWithCondition;
use Symfony\Bridge\Doctrine\Types\DatePointType;
use Symfony\Bridge\Doctrine\Types\DayPointType;
use Symfony\Bridge\Doctrine\Types\TimePointType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;

/**
 * Chooses the condition and the form of a filter together.
 *
 * @internal
 */
final class FilterGuesser
{
    /** Form types of a field that its filter keeps; EntityType and EnumType inherit from ChoiceType. */
    private const array FILTER_FORM_TYPES = [
        ChoiceType::class,
        DateTimeType::class,
        DateType::class,
        TimeType::class,
        NumberType::class,
    ];

    private const array RANGE_TYPES = [
        Types::DATE_MUTABLE,
        Types::DATE_IMMUTABLE,
        Types::DATETIME_MUTABLE,
        Types::DATETIME_IMMUTABLE,
        Types::DATETIMETZ_MUTABLE,
        Types::DATETIMETZ_IMMUTABLE,
        Types::TIME_MUTABLE,
        Types::TIME_IMMUTABLE,
        DatePointType::NAME,
        DayPointType::NAME,
        TimePointType::NAME,
    ];

    public function __construct(
        private readonly FormGuesser $formGuesser,
        private readonly BundleConfiguration $configuration
    ) {
    }

    /**
     * @param FieldMapping|null $mapping Null for an association.
     * @param class-string $formType Form type of the field.
     * @param array<string, mixed> $formOptions Form options of the field.
     * @param array<string, mixed> $ownOptions Form options that only the filter has.
     */
    public function guess(
        ?Filterable $attribute,
        ?FieldMapping $mapping,
        string $formType,
        array $formOptions,
        bool $isFormTypeGuessed,
        array $ownOptions = []
    ): FilterDefinition {
        $condition = $attribute->condition ?? $this->guessCondition($mapping, $isFormTypeGuessed);
        $ownOptions = ($attribute->formOptions ?? []) + $ownOptions;
        $type = $attribute?->formType;
        $expandWhenRequired = false;

        // Whether a value is required depends on the form that contains the filter.
        unset($formOptions['required']);
        // A filter saves nothing, so it does not write like the field.
        unset($formOptions['setter']);
        if ($mapping === null) {
            // They apply to a value that is saved, such as the guessed one of a required association.
            unset($formOptions['constraints']);
            // The choice value of an association is the filter value of the request.
            unset($formOptions['choice_value'], $formOptions['uid_format']);
        }

        if ($type === null) {
            $type = $formType;
            if ($mapping?->type === Types::BOOLEAN && $formType !== ChoiceType::class) {
                $type = ChoiceType::class;
                $expandWhenRequired = !isset($ownOptions['expanded']);
                $ownOptions += [
                    'choices' => ['f0ska.autogrid.choice.yes' => '1', 'f0ska.autogrid.choice.no' => '0'],
                ];
            } elseif (!$this->isFilterFormType($formType)) {
                $type = TextType::class;
            }
            if ($condition === InCondition::class && $this->formGuesser->isFormType($type, ChoiceType::class)) {
                $ownOptions += ['multiple' => true];
            }
        }

        if ($type !== $formType) {
            $formOptions = $this->formGuesser->filterOptions($type, $formOptions);
        }
        $options = $ownOptions + $formOptions;

        if ($condition === RangeCondition::class) {
            $options = [
                'entry_type'    => $type,
                'data'          => ['from' => null, 'to' => null],
                'entry_options' => ['label' => null, 'label_format' => 'f0ska.autogrid.range.%name%'] + $options,
            ];
            $type = CollectionType::class;
        }

        return new FilterDefinition(
            $condition,
            $type,
            $options,
            array_values($attribute->additionalFields ?? []),
            $expandWhenRequired
        );
    }

    private function guessCondition(?FieldMapping $mapping, bool $isFormTypeGuessed): string
    {
        if ($mapping === null) {
            return AssociationCondition::class;
        }

        if (
            $isFormTypeGuessed
            && in_array($mapping->type, self::RANGE_TYPES, true)
            && $this->configuration->formDateAsRange()
        ) {
            return RangeCondition::class;
        }

        return match ($mapping->type) {
            Types::TEXT,
            Types::JSON,
            Types::SIMPLE_ARRAY,
            'array',
            'object'      => ContainsCondition::class,
            Types::STRING => StartsWithCondition::class,
            default       => ExactCondition::class,
        };
    }

    /**
     * @param class-string $type
     */
    private function isFilterFormType(string $type): bool
    {
        foreach (self::FILTER_FORM_TYPES as $allowed) {
            if ($this->formGuesser->isFormType($type, $allowed)) {
                return true;
            }
        }

        return false;
    }
}
