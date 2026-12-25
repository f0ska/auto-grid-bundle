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

namespace F0ska\AutoGridBundle\Definition;

use Doctrine\ORM\Mapping\AssociationMapping;
use Doctrine\ORM\Mapping\FieldMapping;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociationSearch;
use F0ska\AutoGridBundle\Attribute\EntityField\ColumnHtmlClass;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;

/**
 * Field of a grid, independent of a request, a user and a grid instance.
 */
final readonly class FieldDefinition
{
    use CopyTrait;

    /**
     * @param class-string $entityClass Entity class of the grid.
     * @param string $name Unique name in the grid; "association:property" for a property of an associated entity.
     * @param string $property Name of the property that holds the value.
     * @param string|null $parent Association that leads to the property, null for a property of the grid entity.
     * @param bool $toMany Whether a record can have several values because of a to-many association.
     * @param AssociationTarget|null $target Set for an association only.
     * @param FilterDefinition|null $filter Null if the field has no filter.
     * @param AssociationSearch|null $associationSearch Null if a form shows the list of all associated records.
     * @param class-string|null $formType Null if the field has no form.
     * @param array<string, mixed> $formOptions
     * @param list<Permission> $permissions
     * @param bool $allowedByDefault Access when no permission rule applies.
     * @param string|null $viewService Service id of the view service, null to choose it by type.
     * @param string|null $viewTemplate Template of the value, null to choose it by type.
     * @param string|null $format Date or interval format.
     * @param string|null $dql Subquery that provides the value of a virtual field.
     * @param array<array-key, mixed> $customization Data of extension code.
     */
    public function __construct(
        public string $entityClass,
        public string $name,
        public FieldKind $kind,
        public string $label,
        public string $property,
        public ?string $parent = null,
        public bool $toMany = false,
        public ?FieldMapping $fieldMapping = null,
        public ?AssociationMapping $associationMapping = null,
        public ?AssociationTarget $target = null,
        public ?FilterDefinition $filter = null,
        public ?AssociationSearch $associationSearch = null,
        public bool $sortable = false,
        public bool $editable = false,
        public ?string $formType = null,
        public array $formOptions = [],
        public array $permissions = [],
        public bool $allowedByDefault = true,
        public ?string $viewService = null,
        public ?string $viewTemplate = null,
        public ?string $format = null,
        public int $truncate = 0,
        public ?string $valuePrefix = null,
        public ?string $valueSuffix = null,
        public ColumnHtmlClass $htmlClasses = new ColumnHtmlClass(),
        public ?string $dql = null,
        public array $customization = []
    ) {
        if ($kind === FieldKind::Association && $target === null) {
            $this->fail('an association needs its target.');
        }
        if ($editable && $formType === null) {
            $this->fail('an editable field needs a form type.');
        }
        if ($sortable && !$this->canBeOrdered()) {
            $this->fail('a to-many field and a virtual field without DQL cannot be sortable.');
        }
        if ($dql !== null && $toMany) {
            $this->fail('a virtual field with DQL needs a to-one association, because it has one value for a record.');
        }
        if ($filter !== null && !$this->canBeFiltered()) {
            $this->fail('a virtual field and a field behind a to-many association cannot be filtered.');
        }
        if ($filter !== null && $kind === FieldKind::Association && $target->identifier === null) {
            $this->fail(sprintf(
                'it cannot be filtered, because "%s" has a composite key or an identifier with an SQL conversion.',
                $target->entityClass
            ));
        }
        if ($associationSearch !== null && $target?->identifier === null) {
            $this->fail('AssociationSearch needs an association whose target has a supported single identifier.');
        }
        if ($associationSearch !== null && !in_array($associationSearch->field, $target->fields ?? [], true)) {
            $this->fail(sprintf('AssociationSearch names an unknown field "%s".', $associationSearch->field));
        }
    }

    /**
     * Whether a query can use the field as an order.
     */
    public function canBeOrdered(): bool
    {
        return !$this->toMany && ($this->kind !== FieldKind::Virtual || $this->dql !== null);
    }

    /**
     * Whether a filter or a search can use the field.
     */
    public function canBeFiltered(): bool
    {
        return $this->kind !== FieldKind::Virtual && !($this->toMany && $this->kind === FieldKind::AssociatedSubfield);
    }

    private function fail(string $reason): never
    {
        throw new InvalidDefinitionException($this->entityClass, $this->name, $reason);
    }
}
