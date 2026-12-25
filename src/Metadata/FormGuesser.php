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

use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\AssociationMapping;
use Doctrine\ORM\Mapping\FieldMapping;
use Doctrine\ORM\Mapping\JoinColumnMapping;
use F0ska\AutoGridBundle\BundleConfiguration;
use F0ska\AutoGridBundle\Definition\EntityIdentifier;
use InvalidArgumentException;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bridge\Doctrine\Types\AbstractUidType;
use Symfony\Bridge\Doctrine\Types\DatePointType;
use Symfony\Bridge\Doctrine\Types\DayPointType;
use Symfony\Bridge\Doctrine\Types\TimePointType;
use Symfony\Component\Form\Extension\Core\DataAccessor\PropertyPathAccessor;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormRegistryInterface;
use Symfony\Component\Form\Guess\Guess;
use Symfony\Component\Form\Guess\TypeGuess;
use Symfony\Component\OptionsResolver\Debug\OptionsResolverIntrospector;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Throwable;
use TypeError;

/**
 * Chooses the form of a field with the type guessers of Symfony; options of the developer win over every guess.
 *
 * @internal
 */
final class FormGuesser
{
    /** Types that the guessers of Symfony treat as plain text. */
    private const array DATE_POINT_FORM_TYPES = [
        DatePointType::NAME => DateTimeType::class,
        DayPointType::NAME  => DateType::class,
        TimePointType::NAME => TimeType::class,
    ];

    /** Types of keys that a query finds by their text. */
    private const array PLAIN_KEY_TYPES = [
        Types::INTEGER,
        Types::SMALLINT,
        Types::BIGINT,
        Types::STRING,
        Types::ASCII_STRING,
        Types::GUID,
    ];

    /**
     * @param array<string, array{type: class-string, options: array<string, mixed>}> $ownFormTypes
     *     Form types of the bundle by Doctrine type.
     */
    public function __construct(
        private readonly FormRegistryInterface $formRegistry,
        private readonly BundleConfiguration $configuration,
        private readonly EntityManagerInterface $entityManager,
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly array $ownFormTypes
    ) {
    }

    /**
     * @param class-string $class
     * @param array<string, mixed> $options Options set by the developer.
     *
     * @return array{class-string, array<string, mixed>} Form type and options.
     */
    public function guessField(string $class, FieldMapping $mapping, array $options): array
    {
        $guess = $this->formRegistry->getTypeGuesser()?->guessType($class, $mapping->fieldName);
        if ($guess?->getType() === CheckboxType::class && $this->configuration->formBooleanAsSelect()) {
            return [ChoiceType::class, $options + [
                'required' => true,
                'expanded' => false,
                'choices'  => ['f0ska.autogrid.choice.yes' => '1', 'f0ska.autogrid.choice.no' => '0'],
            ]];
        }

        [$type, $guessedOptions] = $this->guessType($guess, $mapping);
        $options += $guessedOptions;
        if ($type === NumberType::class) {
            $options += ['html5' => true];
        }
        if ($mapping->scale > 0) {
            $options['attr'] = ($options['attr'] ?? []) + ['step' => 0.1 ** $mapping->scale];
        }

        $options = $this->addLength($class, $mapping, $type, $options);

        return [
            $type,
            $this->addRequired($class, $mapping->fieldName, $type, (bool) $mapping->nullable, $options, $mapping->type),
        ];
    }

    /**
     * @param class-string $class
     * @param class-string|null $type Form type set by the developer.
     * @param array<string, mixed> $options Options set by the developer.
     *
     * @return array{class-string, array<string, mixed>} Form type and options, without a guess for the label.
     */
    public function guessAssociation(
        string $class,
        AssociationMapping $mapping,
        ?string $type,
        array $options
    ): array {
        $entityOptions = ['class' => $mapping->targetEntity, 'multiple' => $mapping->isToMany()];
        $guesser = $this->formRegistry->getTypeGuesser();
        $isTypeGuessed = $type === null;
        if ($type === null) {
            $guess = $guesser?->guessType($class, $mapping->fieldName);
            $type = $guess?->getType() ?? EntityType::class;
            $options += $guess?->getOptions() ?? $entityOptions;
        } elseif ($this->isFormType($type, EntityType::class)) {
            $options += $entityOptions;
        }

        if ($mapping->isToOneOwningSide()) {
            $nullable = array_all(
                $mapping->joinColumns,
                static fn(JoinColumnMapping $column): bool => $column->nullable !== false
            );
            if (!$isTypeGuessed && $nullable && !($options['required'] ?? false)) {
                return [$type, $options];
            }
            if (!$nullable && count($mapping->joinColumns) > 1) {
                // The guesser of Symfony reads only a single join column.
                $options += ['required' => true];
            }

            return [$type, $this->addRequired($class, $mapping->fieldName, $type, $nullable, $options)];
        }
        if (!$isTypeGuessed) {
            return [$type, $options];
        }
        $required = $guesser?->guessRequired($class, $mapping->fieldName);
        if ($required !== null) {
            $options += ['required' => $required->getValue()];
        }

        return [$type, $options];
    }

    /**
     * Returns the option "choice_value" for keys that EntityType cannot write as text or find by that text.
     *
     * @return array<string, mixed>
     */
    public function guessChoiceValue(?EntityIdentifier $identifier): array
    {
        if ($identifier === null || $this->isSupportedKey($identifier)) {
            return [];
        }

        return ['choice_value' => fn(?object $record): string => $record === null
            ? ''
            : $identifier->toString($record, $this->entityManager)];
    }

    private function isSupportedKey(EntityIdentifier $identifier): bool
    {
        // The query of EntityType binds the key of an associated entity as plain text.
        return in_array($identifier->type, self::PLAIN_KEY_TYPES, true)
            || ($identifier->target === null && Type::getType($identifier->type) instanceof AbstractUidType);
    }

    /**
     * Whether the type is the parent type or inherits from it.
     *
     * @param class-string $type
     * @param class-string $parent
     */
    public function isFormType(string $type, string $parent): bool
    {
        for ($resolved = $this->formRegistry->getType($type); $resolved !== null; $resolved = $resolved->getParent()) {
            if ($resolved->getInnerType() instanceof $parent) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keeps the options that the type accepts.
     *
     * @param class-string $type
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public function filterOptions(string $type, array $options): array
    {
        $resolver = $this->formRegistry->getType($type)->getOptionsResolver();

        return array_filter(
            $options,
            static fn(string $option): bool => $resolver->isDefined($option),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @return array{class-string, array<string, mixed>}
     */
    private function guessType(?TypeGuess $guess, FieldMapping $mapping): array
    {
        // Only a guesser of the application is that sure about types which Symfony does not know.
        if ($guess === null || $guess->getConfidence() < Guess::HIGH_CONFIDENCE) {
            if (isset($this->ownFormTypes[$mapping->type])) {
                $form = $this->ownFormTypes[$mapping->type];

                return [$form['type'], $form['options']];
            }
            if (isset(self::DATE_POINT_FORM_TYPES[$mapping->type])) {
                return [self::DATE_POINT_FORM_TYPES[$mapping->type], ['input' => 'date_point']];
            }
            // The guesser of Symfony reads the type of the property and does not see a private one of a parent class.
            if ($mapping->enumType !== null) {
                return [EnumType::class, ['class' => $mapping->enumType]];
            }
        }

        return $guess === null ? [TextType::class, []] : [$guess->getType(), $guess->getOptions()];
    }

    /**
     * @param class-string $class
     * @param class-string $type
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function addLength(string $class, FieldMapping $mapping, string $type, array $options): array
    {
        if (isset($this->ownFormTypes[$mapping->type]) || !$this->isFormType($type, TextType::class)) {
            return $options;
        }

        $length = $this->formRegistry->getTypeGuesser()?->guessMaxLength($class, $mapping->fieldName)?->getValue();
        if ($length === null) {
            return $options;
        }

        $options['attr'] = ($options['attr'] ?? []) + ['maxlength' => $length];
        if ($mapping->length === null) {
            return $options;
        }

        $effectiveLength = min($mapping->length, (int) $options['attr']['maxlength'] ?: $mapping->length);

        return $this->addConstraint($options, new Length(max: $effectiveLength));
    }

    /**
     * @param class-string $class
     * @param class-string $type
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function addRequired(
        string $class,
        string $property,
        string $type,
        bool $nullable,
        array $options,
        ?string $doctrineType = null
    ): array {
        $isSetByDeveloper = isset($options['required']);
        $options += [
            'required' => (bool) $this->formRegistry
                ->getTypeGuesser()
                ?->guessRequired($class, $property)
                ?->getValue(),
        ];

        if ($doctrineType === Types::BOOLEAN) {
            return $nullable
                ? $options
                : $this->addSetter($type, $this->addConstraint($options, new NotNull()));
        }
        if ($options['required'] && ($isSetByDeveloper || !$nullable)) {
            return $this->addSetter($type, $this->addConstraint($options, new NotBlank()));
        }

        return $options;
    }

    /**
     * Lets the constraint report a missing value that the record refuses, because Symfony writes before it validates.
     *
     * @param class-string $type
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function addSetter(string $type, array $options): array
    {
        $resolver = $this->formRegistry->getType($type)->getOptionsResolver();
        if ((new OptionsResolverIntrospector($resolver))->getDefault('setter') !== null) {
            return $options;
        }
        $accessor = new PropertyPathAccessor($this->propertyAccessor);

        return $options + [
            'setter' => static function (
                object|array &$record,
                mixed $value,
                FormInterface $form
            ) use ($accessor): void {
                try {
                    $accessor->setValue($record, $value, $form);
                } catch (Throwable $exception) {
                    $isRefusal = $exception instanceof TypeError || $exception instanceof InvalidArgumentException;
                    if ($value !== null || !$isRefusal) {
                        throw $exception;
                    }
                }
            },
        ];
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function addConstraint(array $options, Length|NotBlank|NotNull $constraint): array
    {
        $constraints = $options['constraints'] ?? [];
        $options['constraints'] = [...(is_array($constraints) ? $constraints : [$constraints]), $constraint];

        return $options;
    }
}
