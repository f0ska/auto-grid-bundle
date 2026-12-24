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

use Attribute;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\FieldMapping;
use F0ska\AutoGridBundle\Attribute\AttributeInterface;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\ColumnHtmlClass;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;
use F0ska\AutoGridBundle\Attribute\EntityField\FormType;
use F0ska\AutoGridBundle\Attribute\EntityField\GridTruncate;
use F0ska\AutoGridBundle\Attribute\EntityField\Label;
use F0ska\AutoGridBundle\Attribute\EntityField\Position;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\EntityField\ValuePrefix;
use F0ska\AutoGridBundle\Attribute\EntityField\ValueSuffix;
use F0ska\AutoGridBundle\Attribute\EntityField\ViewService;
use F0ska\AutoGridBundle\Attribute\EntityField\ViewTemplate;
use F0ska\AutoGridBundle\Attribute\EntityField\VirtualColumn;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Attribute\Permission\DisallowFieldsByDefault;
use F0ska\AutoGridBundle\DBAL\TypesCompatibility;
use F0ska\AutoGridBundle\Definition\AssociationTarget;
use F0ska\AutoGridBundle\Definition\ColumnHtmlClasses;
use F0ska\AutoGridBundle\Definition\EntityIdentifier;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Definition\PermissionRule;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Service\ConfigurationService;
use ReflectionAttribute;
use ReflectionClass;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

use function Symfony\Component\String\u;

/**
 * Builds the fields of an entity definition.
 *
 * @internal
 */
final class FieldDefinitionBuilder
{
    private const array FORMATS = [
        Types::DATE_MUTABLE                  => 'date',
        Types::DATE_IMMUTABLE                => 'date',
        Types::DATEINTERVAL                  => 'interval',
        Types::DATETIME_MUTABLE              => 'datetime',
        Types::DATETIME_IMMUTABLE            => 'datetime',
        Types::DATETIMETZ_MUTABLE            => 'datetime',
        Types::DATETIMETZ_IMMUTABLE          => 'datetime',
        Types::TIME_MUTABLE                  => 'time',
        Types::TIME_IMMUTABLE                => 'time',
        TypesCompatibility::TYPES_DATE_POINT => 'datetime',
        TypesCompatibility::TYPES_DAY_POINT  => 'date',
        TypesCompatibility::TYPES_TIME_POINT => 'time',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AttributeReader $attributeReader,
        private readonly IndexDetector $indexDetector,
        private readonly FormGuesser $formGuesser,
        private readonly FilterGuesser $filterGuesser,
        private readonly ConfigurationService $configuration
    ) {
    }

    /**
     * @param array<string, AttributeList> $attributes Attributes by property name.
     *
     * @return FieldDefinition[] In display order.
     */
    public function build(ClassMetadata $metadata, array $attributes, bool $allowedByDefault): array
    {
        // The keys are compared as strings: position, order of the field within its kind, kind.
        $fields = [];
        foreach ($metadata->getFieldNames() as $index => $name) {
            $list = $attributes[$name] ?? new AttributeList();
            $key = sprintf('%d_%d', $this->getPosition($list), $index);
            $fields[$key] = $this->buildScalar($metadata, $name, $list, $allowedByDefault);
        }

        foreach ($this->getVirtualNames($metadata, $attributes) as $index => $name) {
            $key = sprintf('%d_%d_virtual', $this->getPosition($attributes[$name]), $index);
            $fields[$key] = $this->buildVirtual($metadata, $name, $attributes[$name], $allowedByDefault);
        }

        foreach ($metadata->getAssociationNames() as $index => $name) {
            $list = $attributes[$name] ?? new AttributeList();
            $key = sprintf('%d_a%d', $this->getPosition($list), $index);
            $fields[$key] = $this->buildAssociation($metadata, $name, $list, $allowedByDefault);

            foreach ($this->buildSubfields($metadata, $name, $list, $index) as $subIndex => [$position, $field]) {
                $fields[sprintf('%d_v%d_%d', $position, $index, $subIndex)] = $field;
            }
        }

        foreach ($attributes as $name => $list) {
            if ($list->get(AssociatedField::class) !== null && !$metadata->hasAssociation($name)) {
                $this->fail($metadata, $name, 'AssociatedField needs an association.');
            }
        }

        ksort($fields, SORT_STRING);

        return array_values($fields);
    }

    /**
     * Returns null if the entity has a composite key.
     */
    public function buildIdentifier(ClassMetadata $metadata): ?EntityIdentifier
    {
        if ($metadata->isIdentifierComposite) {
            return null;
        }

        $property = $metadata->getSingleIdentifierFieldName();
        if ($metadata->hasAssociation($property)) {
            $target = $this->entityManager->getClassMetadata($metadata->getAssociationTargetClass($property));
            $type = $this->buildIdentifier($target)?->type;
        } else {
            $type = $metadata->getTypeOfField($property);
        }

        return $type === null ? null : new EntityIdentifier($metadata->getName(), $property, $type);
    }

    /**
     * @return list<PermissionRule>
     */
    public function buildPermissions(AttributeList $attributes): array
    {
        return array_map(
            static fn(Permission $permission): PermissionRule => new PermissionRule(
                $permission->action === null ? null : u($permission->action)->snake()->toString(),
                $permission->allow,
                $permission->role,
                $permission->gridId
            ),
            $attributes->all(Permission::class)
        );
    }

    private function buildScalar(
        ClassMetadata $metadata,
        string $name,
        AttributeList $attributes,
        bool $allowedByDefault
    ): FieldDefinition {
        return $this->buildField(
            $attributes,
            [
                'entityClass'      => $metadata->getName(),
                'name'             => $name,
                'kind'             => FieldKind::Scalar,
                'property'         => $name,
                'allowedByDefault' => $allowedByDefault,
            ] + $this->describeMappedField($metadata, $name, $attributes, true)
        );
    }

    private function buildVirtual(
        ClassMetadata $metadata,
        string $name,
        AttributeList $attributes,
        bool $allowedByDefault
    ): FieldDefinition {
        return $this->buildField(
            $attributes,
            [
                'entityClass'      => $metadata->getName(),
                'name'             => $name,
                'kind'             => FieldKind::Virtual,
                'property'         => $name,
                'allowedByDefault' => $allowedByDefault,
            ] + $this->describeVirtualField($attributes, true)
        );
    }

    private function buildAssociation(
        ClassMetadata $metadata,
        string $name,
        AttributeList $attributes,
        bool $allowedByDefault
    ): FieldDefinition {
        $target = $this->entityManager->getClassMetadata($metadata->getAssociationTargetClass($name));
        $targetIdentifier = $this->buildIdentifier($target);
        $toMany = $metadata->isCollectionValuedAssociation($name);
        $explicitType = $attributes->get(FormType::class)?->value;

        [$formType, $formOptions] = $this->formGuesser->guessAssociation(
            $metadata->getName(),
            $name,
            $target->getName(),
            $toMany,
            $explicitType,
            $attributes->get(FormOptions::class)->value ?? []
        );
        if ($this->formGuesser->isFormType($formType, EntityType::class)) {
            $formOptions += ['choice_label' => $this->guessLabel($target)];
        }

        $filterable = $attributes->get(Filterable::class);
        $isFilterable = $filterable->enabled ?? $targetIdentifier !== null;

        return $this->buildField($attributes, [
            'entityClass'        => $metadata->getName(),
            'name'               => $name,
            'kind'               => FieldKind::Association,
            'property'           => $name,
            'allowedByDefault'   => $allowedByDefault,
            'toMany'             => $toMany,
            'associationMapping' => $metadata->getAssociationMapping($name),
            'target'             => new AssociationTarget(
                $target->getName(),
                $targetIdentifier,
                array_key_exists('choice_label', $formOptions)
                    ? $formOptions['choice_label']
                    : $this->guessLabel($target),
                $this->getComparableNames($target),
                $this->readTargetPermissions($target),
                $this->isAllowedByDefault($target->getReflectionClass())
            ),
            'filter'             => $isFilterable
                ? $this->filterGuesser->guess($filterable, null, $formType, $formOptions, $explicitType === null)
                : null,
            'sortable'           => !$toMany && ($attributes->get(Sortable::class)->allowed ?? true),
            'editable'           => true,
            'formType'           => $formType,
            'formOptions'        => $formOptions,
        ]);
    }

    /**
     * @return iterable<array{int, FieldDefinition}> Position and field.
     */
    private function buildSubfields(
        ClassMetadata $metadata,
        string $association,
        AttributeList $attributes,
        int $defaultPosition
    ): iterable {
        $subfields = [];
        foreach ($attributes->all(AssociatedField::class) as $subfield) {
            $subfields[$subfield->name] = $subfield;
        }
        if ($subfields === []) {
            return;
        }

        $target = $this->entityManager->getClassMetadata($metadata->getAssociationTargetClass($association));
        $reflection = $target->getReflectionClass();
        $targetAttributes = $this->attributeReader->readProperties($reflection);
        $virtualNames = $this->getVirtualNames($target, $targetAttributes);
        $allowedByDefault = $this->isAllowedByDefault($reflection);

        foreach (array_values($subfields) as $index => $subfield) {
            $name = $association . ':' . $subfield->name;
            $options = $this->checkSubfieldOptions($metadata, $name, $subfield->options);
            $list = ($targetAttributes[$subfield->name] ?? new AttributeList())->with($options->all(
                AttributeInterface::class
            ));
            $isVirtual = in_array($subfield->name, $virtualNames, true);
            if (!$isVirtual && !$target->hasField($subfield->name)) {
                $this->fail($metadata, $name, sprintf(
                    'AssociatedField needs a mapped field or a virtual column of "%s".',
                    $target->getName()
                ));
            }

            $canSort = $subfield->canSort ?? $options->get(Sortable::class)?->allowed;
            $canFilter = $subfield->canFilter ?? $options->get(Filterable::class)?->enabled;
            $isToMany = $metadata->isCollectionValuedAssociation($association);

            yield $index => [
                $subfield->position ?? $options->get(Position::class)->value ?? $defaultPosition,
                $this->buildField($list, array_filter(['label' => $subfield->label], is_string(...)) + [
                    'entityClass'      => $metadata->getName(),
                    'name'             => $name,
                    'kind'             => $isVirtual ? FieldKind::Virtual : FieldKind::AssociatedSubfield,
                    'property'         => $subfield->name,
                    'parent'           => $association,
                    'toMany'           => $isToMany,
                    'allowedByDefault' => $allowedByDefault,
                ] + ($isVirtual
                    ? $this->describeVirtualField($list, !$isToMany, $canSort)
                    : $this->describeMappedField($target, $subfield->name, $list, !$isToMany, $canSort, $canFilter))),
            ];
        }
    }

    /**
     * Adds what the attributes say about every kind of field.
     *
     * @param array<string, mixed> $values Constructor arguments of the definition.
     */
    private function buildField(AttributeList $attributes, array $values): FieldDefinition
    {
        $columnClass = $attributes->get(ColumnHtmlClass::class);

        return new FieldDefinition(...$values + [
            'label'       => $attributes->get(Label::class)->value ?? $this->guessFieldLabel($values['name']),
            'permissions' => $this->buildPermissions($attributes),
            'viewService' => $attributes->get(ViewService::class)?->service,
            'viewTemplate' => $attributes->get(ViewTemplate::class)?->template,
            'truncate'    => ($attributes->get(GridTruncate::class)->value ?? 0)
                ?: $this->configuration->getGridTextTruncate(),
            'valuePrefix' => $attributes->get(ValuePrefix::class)?->value,
            'valueSuffix' => $attributes->get(ValueSuffix::class)?->value,
            'htmlClasses' => $columnClass === null ? new ColumnHtmlClasses() : new ColumnHtmlClasses(
                $columnClass->columnClass,
                $columnClass->headerClass,
                $columnClass->valueClass,
                $columnClass->override
            ),
            'attributes'  => $attributes->ofApplication(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function describeMappedField(
        ClassMetadata $metadata,
        string $name,
        AttributeList $attributes,
        bool $canBeOrdered,
        ?bool $canSort = null,
        ?bool $canFilter = null
    ): array {
        $mapping = $metadata->getFieldMapping($name);
        $filterable = $attributes->get(Filterable::class);
        $formType = $attributes->get(FormType::class)?->value;
        $formOptions = $attributes->get(FormOptions::class)->value ?? [];
        $isGuessed = $formType === null;
        $description = [
            'fieldMapping' => $mapping,
            'format'       => $this->getFormat($mapping),
        ];

        if ($isGuessed && in_array($mapping->type, [Types::BLOB, Types::BINARY], true)) {
            return $description;
        }
        if ($isGuessed) {
            [$formType, $formOptions] = $this->formGuesser->guessField($metadata->getName(), $mapping, $formOptions);
        }

        $canSort ??= $attributes->get(Sortable::class)?->allowed;
        $canFilter ??= $filterable?->enabled;
        $hasIndex = ($canSort === null || $canFilter === null) && $this->indexDetector->hasIndex($metadata, $name);

        return $description + [
            'formType'    => $formType,
            'formOptions' => $formOptions,
            'editable'    => true,
            'sortable'    => $canBeOrdered && ($canSort ?? $hasIndex),
            'filter'      => $canFilter ?? $hasIndex
                ? $this->filterGuesser->guess($filterable, $mapping, $formType, $formOptions, $isGuessed)
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function describeVirtualField(AttributeList $attributes, bool $canBeOrdered, ?bool $canSort = null): array
    {
        $dql = $attributes->get(VirtualColumn::class)?->dql ?: null;
        $canSort ??= $attributes->get(Sortable::class)->allowed ?? false;

        return [
            'dql'      => $dql,
            'sortable' => $canBeOrdered && $dql !== null && $canSort,
        ];
    }

    /**
     * @param array<string, AttributeList> $attributes
     *
     * @return list<string>
     */
    private function getVirtualNames(ClassMetadata $metadata, array $attributes): array
    {
        return array_values(array_filter(
            array_keys($attributes),
            static fn(string $name): bool => $attributes[$name]->get(VirtualColumn::class) !== null
                && !$metadata->hasField($name)
                && !$metadata->hasAssociation($name)
        ));
    }

    /**
     * @param array<array-key, mixed> $options
     */
    private function checkSubfieldOptions(ClassMetadata $metadata, string $name, array $options): AttributeList
    {
        foreach ($options as $option) {
            if (
                !$option instanceof AttributeInterface
                || $option instanceof AssociatedField
                || $option instanceof VirtualColumn
                || !$this->isPropertyAttribute($option)
            ) {
                $this->fail($metadata, $name, sprintf(
                    'options of AssociatedField must be field attributes, %s given.',
                    get_debug_type($option)
                ));
            }
        }

        return new AttributeList(array_values($options));
    }

    private function isPropertyAttribute(AttributeInterface $option): bool
    {
        foreach ((new ReflectionClass($option))->getAttributes(Attribute::class) as $attribute) {
            return ($attribute->newInstance()->flags & Attribute::TARGET_PROPERTY) !== 0;
        }

        return false;
    }

    private function isAllowedByDefault(ReflectionClass $class): bool
    {
        return $class->getAttributes(DisallowFieldsByDefault::class, ReflectionAttribute::IS_INSTANCEOF) === [];
    }

    /**
     * Reads the rules of all fields of an associated entity, because a search may name a field without a grid field.
     *
     * @return array<string, list<PermissionRule>>
     */
    private function readTargetPermissions(ClassMetadata $target): array
    {
        return array_filter(array_map(
            $this->buildPermissions(...),
            $this->attributeReader->readProperties($target->getReflectionClass(), Permission::class)
        ));
    }

    private function getPosition(AttributeList $attributes): int
    {
        return $attributes->get(Position::class)->value ?? 0;
    }

    private function getFormat(FieldMapping $mapping): ?string
    {
        $format = self::FORMATS[$mapping->type] ?? null;

        return $format === null ? null : $this->configuration->getFieldFormat($format);
    }

    private function guessFieldLabel(string $name): string
    {
        return u($name)->snake()->replace('_', ' ')->title()->toString();
    }

    private function guessLabel(ClassMetadata $target): string
    {
        $names = $target->getFieldNames();
        foreach ($this->configuration->getRelationLabelCandidates() as $candidate) {
            foreach ($names as $name) {
                if (str_contains(strtolower($name), strtolower($candidate))) {
                    return $name;
                }
            }
        }

        return $target->getIdentifierFieldNames()[0];
    }

    /**
     * @return list<string>
     */
    private function getComparableNames(ClassMetadata $target): array
    {
        return [
            ...$target->getFieldNames(),
            ...array_filter($target->getAssociationNames(), $target->isSingleValuedAssociation(...)),
        ];
    }

    private function fail(ClassMetadata $metadata, string $field, string $reason): never
    {
        throw new InvalidDefinitionException($metadata->getName(), $field, $reason);
    }
}
