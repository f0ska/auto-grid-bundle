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

use F0ska\AutoGridBundle\Attribute\Entity\ActionRoute;
use F0ska\AutoGridBundle\Attribute\Entity\AdvancedFilter;
use F0ska\AutoGridBundle\Attribute\Entity\ExportAction;
use F0ska\AutoGridBundle\Attribute\Entity\HtmlClass;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;

/**
 * Entity of a grid, independent of a request, a user and a grid instance.
 */
final readonly class EntityDefinition
{
    use CopyTrait;

    /** @var array<string, FieldDefinition> By name, in display order. */
    public array $fields;

    /** Null if there is no advanced filter or it is not enabled. */
    public ?AdvancedFilter $advancedFilter;

    /**
     * @param class-string $entityClass
     * @param FieldDefinition[] $fields In display order.
     * @param array<string, string> $defaultOrder Directions by field name.
     * @param list<Permission> $permissions
     * @param bool $allowedByDefault Access when no permission rule applies.
     * @param list<RowActionPermission> $rowActionPermissions
     * @param array<string, FieldsetDefinition> $fieldsets By code.
     * @param array<string, MassAction> $massActions By code.
     * @param array<string, ExportAction> $exportActions By code.
     * @param array<string, ButtonDisplay> $buttons By action code.
     * @param array<string, ActionRoute> $routes By action code.
     * @param array<string, class-string> $formTypes By action code.
     * @param string[]|null $formThemes Null to use the themes of the request or the configuration.
     * @param non-empty-list<int> $pageLimits The first one is the default.
     * @param array<string, string> $templates Template paths by template area.
     */
    public function __construct(
        public string $entityClass,
        public EntityIdentifier $identifier,
        array $fields,
        public ?string $title = null,
        public array $defaultOrder = [],
        public array $permissions = [],
        public bool $allowedByDefault = true,
        public array $rowActionPermissions = [],
        public ?Searchable $search = null,
        ?AdvancedFilter $advancedFilter = null,
        public array $fieldsets = [],
        public array $massActions = [],
        public array $exportActions = [],
        public array $buttons = [],
        public array $routes = [],
        public array $formTypes = [],
        public ?array $formThemes = null,
        public array $pageLimits = [10],
        public ?string $redirectOnSubmit = null,
        public bool $hasCustomAction = false,
        public HtmlClass $htmlClasses = new HtmlClass(),
        public array $templates = []
    ) {
        $fieldsByName = [];
        foreach ($fields as $field) {
            $fieldsByName[$field->name] = $field;
        }
        $this->fields = $fieldsByName;
        $this->advancedFilter = $advancedFilter?->enabled ? $advancedFilter : null;

        $this->checkFieldReferences();
    }

    /**
     * Returns a copy in which the field replaces the field of the same name or is added as the last one.
     */
    public function withField(FieldDefinition $field): self
    {
        return $this->with(fields: [...$this->fields, $field->name => $field]);
    }

    /**
     * Finds the field of a query path such as "title", "author:email" or "author.email".
     */
    public function findField(string $path): ?FieldDefinition
    {
        return $this->fields[$path] ?? $this->fields[str_replace('.', ':', $path)] ?? null;
    }

    /**
     * Returns the identifier whose values a field has: of the associated entity or of the entity that has the field.
     */
    public function findIdentifier(FieldDefinition $field): ?EntityIdentifier
    {
        if ($field->target !== null) {
            return $field->target->identifier;
        }
        $identifier = $field->parent === null
            ? $this->identifier
            : ($this->fields[$field->parent] ?? null)?->target?->identifier;

        return $identifier?->property === $field->property && $field->kind !== FieldKind::Virtual ? $identifier : null;
    }

    private function checkFieldReferences(): void
    {
        foreach ($this->defaultOrder as $name => $direction) {
            if (!isset($this->fields[$name])) {
                $this->fail($name, 'the default order names an unknown field.');
            }
            if (!$this->fields[$name]->canBeOrdered()) {
                $this->fail($name, 'a to-many field and a virtual field without DQL cannot be a default order.');
            }
            if (!in_array(strtolower($direction), ['asc', 'desc'], true)) {
                $this->fail($name, sprintf('unknown order direction "%s".', $direction));
            }
        }

        foreach ($this->search->fields ?? [] as $path) {
            $this->checkSearchField($path);
        }

        foreach ($this->fields as $field) {
            foreach ($field->filter->additionalFields ?? [] as $name) {
                if (!isset($this->fields[$name])) {
                    $this->fail($field->name, sprintf('unknown additional filter field "%s".', $name));
                }
                if (!$this->fields[$name]->canBeFiltered()) {
                    $this->fail($field->name, sprintf(
                        'additional filter field "%s" is virtual or behind a to-many association.',
                        $name
                    ));
                }
            }
        }
    }

    private function checkSearchField(string $path): void
    {
        $field = $this->findField($path);
        if ($field === null) {
            [$association, $property] = explode('.', str_replace(':', '.', $path), 2) + [1 => ''];
            if ($this->fields[$association]->toMany ?? false) {
                $this->fail($path, 'a field behind a to-many association cannot be searched.');
            }
            $target = $this->fields[$association]->target ?? null;
            if ($target === null || ($target->fields !== null && !in_array($property, $target->fields, true))) {
                $this->fail($path, 'the search names an unknown field.');
            }

            return;
        }

        if ($field->kind === FieldKind::Virtual || $field->toMany) {
            $this->fail($path, 'a virtual field, a to-many association and a field behind one cannot be searched.');
        }
        if ($field->kind === FieldKind::Association && $field->target?->identifier === null) {
            $this->fail(
                $path,
                'an association with a composite key or an SQL conversion of its key cannot be searched, name its field.'
            );
        }
    }

    private function fail(string $field, string $reason): never
    {
        throw new InvalidDefinitionException($this->entityClass, $field, $reason);
    }
}
