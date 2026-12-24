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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use F0ska\AutoGridBundle\Attribute\Entity\ActionButtonDisplay;
use F0ska\AutoGridBundle\Attribute\Entity\ActionFormType;
use F0ska\AutoGridBundle\Attribute\Entity\ActionRoute;
use F0ska\AutoGridBundle\Attribute\Entity\AdvancedFilter;
use F0ska\AutoGridBundle\Attribute\Entity\ExportAction;
use F0ska\AutoGridBundle\Attribute\Entity\Fieldset;
use F0ska\AutoGridBundle\Attribute\Entity\FormThemes;
use F0ska\AutoGridBundle\Attribute\Entity\HasCustomAction;
use F0ska\AutoGridBundle\Attribute\Entity\HtmlClass;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Attribute\Entity\PageLimits;
use F0ska\AutoGridBundle\Attribute\Entity\RedirectOnSubmit;
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Attribute\Entity\Template;
use F0ska\AutoGridBundle\Attribute\Entity\Title;
use F0ska\AutoGridBundle\Attribute\EntityField\AddToFieldset;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\Permission\DisallowActionsByDefault;
use F0ska\AutoGridBundle\Attribute\Permission\DisallowFieldsByDefault;
use F0ska\AutoGridBundle\Definition\ActionRouteDefinition;
use F0ska\AutoGridBundle\Definition\AdvancedFilterDefinition;
use F0ska\AutoGridBundle\Definition\ButtonDisplay;
use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\EntityIdentifier;
use F0ska\AutoGridBundle\Definition\FieldsetDefinition;
use F0ska\AutoGridBundle\Definition\HtmlClasses;
use F0ska\AutoGridBundle\Definition\RowActionRule;
use F0ska\AutoGridBundle\Definition\SearchDefinition;
use F0ska\AutoGridBundle\Definition\SelectableAction;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Query\Search\DefaultSearch;
use F0ska\AutoGridBundle\Service\ConfigurationService;

use function Symfony\Component\String\u;

/**
 * Provides the definition of an entity class, built once per process.
 *
 * @internal
 */
final class DefinitionProvider
{
    /** @var array<class-string, EntityDefinition> */
    private array $definitions = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AttributeReader $attributeReader,
        private readonly FieldDefinitionBuilder $fieldBuilder,
        private readonly DefinitionChecker $checker,
        private readonly ConfigurationService $configuration
    ) {
    }

    /**
     * @param class-string $entityClass
     */
    public function get(string $entityClass): EntityDefinition
    {
        return $this->definitions[$entityClass] ??= $this->build($entityClass);
    }

    /**
     * @param class-string $entityClass
     */
    private function build(string $entityClass): EntityDefinition
    {
        $metadata = $this->entityManager->getClassMetadata($entityClass);
        $identifier = EntityIdentifier::create($metadata, $this->entityManager);
        if ($identifier === null) {
            throw new InvalidDefinitionException(
                $metadata->getName(),
                implode(', ', $metadata->getIdentifierFieldNames()),
                'a composite key and a key whose Doctrine type has an SQL conversion are not supported.'
            );
        }

        $attributes = $this->attributeReader->readClass($metadata->getReflectionClass());
        $fieldAttributes = $this->attributeReader->readProperties($metadata->getReflectionClass());
        $fields = $this->fieldBuilder->build(
            $metadata,
            $fieldAttributes,
            $attributes->get(DisallowFieldsByDefault::class) === null
        );
        $fieldAttributes = $this->getAttributesByField($fieldAttributes, array_column($fields, 'name'));

        $definition = new EntityDefinition(
            entityClass: $metadata->getName(),
            identifier: $identifier,
            fields: $fields,
            title: $attributes->get(Title::class)->value ?? $this->guessTitle($metadata),
            defaultOrder: $this->buildDefaultOrder($fieldAttributes),
            permissions: $this->fieldBuilder->buildPermissions($attributes),
            allowedByDefault: $attributes->get(DisallowActionsByDefault::class) === null,
            rowActionRules: array_map(
                static fn(RowActionPermission $rule): RowActionRule => new RowActionRule(
                    $rule->attribute,
                    array_values(array_unique($rule->actions)),
                    $rule->effect === RowActionPermission::Deny,
                    $rule->withContext
                ),
                $attributes->all(RowActionPermission::class)
            ),
            search: $this->buildSearch($attributes->get(Searchable::class)),
            advancedFilter: $this->buildAdvancedFilter($attributes->get(AdvancedFilter::class)),
            fieldsets: $this->buildFieldsets($attributes, $fieldAttributes),
            massActions: $this->buildSelectableActions($attributes->all(MassAction::class)),
            exportActions: $this->buildSelectableActions($attributes->all(ExportAction::class)),
            buttons: $this->buildButtons($attributes),
            routes: $this->buildRoutes($attributes),
            formTypes: $this->buildFormTypes($attributes),
            formThemes: $attributes->get(FormThemes::class)?->value,
            pageLimits: $this->buildPageLimits($attributes->get(PageLimits::class)),
            redirectOnSubmit: $attributes->get(RedirectOnSubmit::class)?->value,
            hasCustomAction: $attributes->get(HasCustomAction::class)->value ?? false,
            htmlClasses: $this->buildHtmlClasses($attributes->get(HtmlClass::class)),
            templates: array_column($attributes->all(Template::class), 'templatePath', 'area'),
            attributes: $attributes->ofApplication()
        );
        $this->checker->check($definition);

        return $definition;
    }

    /**
     * Combines the attributes of properties and the options of associated fields.
     *
     * @param array<string, AttributeList> $attributes Attributes by property name.
     * @param list<string> $names Names of the fields in the definition.
     *
     * @return array<string, AttributeList> By field name, in the order of declaration.
     */
    private function getAttributesByField(array $attributes, array $names): array
    {
        $result = [];
        foreach ($attributes as $name => $list) {
            $result[$name] = $list;
            foreach ($list->all(AssociatedField::class) as $subfield) {
                $result[$name . ':' . $subfield->name] = new AttributeList($subfield->options);
            }
        }

        return array_intersect_key($result, array_flip($names));
    }

    /**
     * @param array<string, AttributeList> $fieldAttributes
     *
     * @return array<string, string>
     */
    private function buildDefaultOrder(array $fieldAttributes): array
    {
        $attributes = array_filter(
            array_map(static fn(AttributeList $list): ?Sortable => $list->get(Sortable::class), $fieldAttributes),
            static fn(?Sortable $attribute): bool => $attribute?->direction !== null
        );
        uasort($attributes, static fn(Sortable $a, Sortable $b): int => $b->priority <=> $a->priority);

        return array_map(static fn(Sortable $attribute): string => (string) $attribute->direction, $attributes);
    }

    private function buildSearch(?Searchable $attribute): ?SearchDefinition
    {
        if ($attribute === null || $attribute->fields === []) {
            return null;
        }

        return new SearchDefinition(
            array_values($attribute->fields),
            $attribute->service ?? DefaultSearch::class,
            $attribute->minLength,
            $attribute->maxLength,
            $attribute->fieldSelector
        );
    }

    private function buildAdvancedFilter(?AdvancedFilter $attribute): ?AdvancedFilterDefinition
    {
        return $attribute === null || !$attribute->enabled
            ? null
            : new AdvancedFilterDefinition($attribute->display, $attribute->collapsed);
    }

    /**
     * @param array<string, AttributeList> $fieldAttributes
     *
     * @return array<string, FieldsetDefinition>
     */
    private function buildFieldsets(AttributeList $attributes, array $fieldAttributes): array
    {
        $fields = [];
        foreach ($fieldAttributes as $name => $list) {
            $attribute = $list->get(AddToFieldset::class);
            if ($attribute !== null) {
                $fields[$this->toFieldsetCode($attribute->nameOrCode)][] = $name;
            }
        }

        $fieldsets = [];
        foreach ($attributes->all(Fieldset::class) as $fieldset) {
            $code = $this->toFieldsetCode($fieldset->code ?? $fieldset->name);
            $fieldsets[$code] = new FieldsetDefinition($fieldset->name, $fieldset->class, $fields[$code] ?? []);
        }

        return $fieldsets;
    }

    private function toFieldsetCode(string $nameOrCode): string
    {
        return u($nameOrCode)->ascii()->snake()->toString();
    }

    /**
     * @param list<MassAction>|list<ExportAction> $attributes
     *
     * @return array<string, SelectableAction>
     */
    private function buildSelectableActions(array $attributes): array
    {
        $actions = [];
        foreach ($attributes as $attribute) {
            $code = u($attribute->code ?? $attribute->name)->snake()->toString();
            $actions[$code] = new SelectableAction(
                $attribute->name,
                $code,
                $attribute->role,
                $attribute instanceof ExportAction && $attribute->full
            );
        }

        return $actions;
    }

    /**
     * @return array<string, ButtonDisplay>
     */
    private function buildButtons(AttributeList $attributes): array
    {
        $buttons = [];
        foreach ($this->configuration->getDefaultButtonsPositions() as $action => $positions) {
            $buttons[$action] = new ButtonDisplay(
                $positions['display_in_grid'] ?? null,
                $positions['display_in_create'] ?? null,
                $positions['display_in_edit'] ?? null,
                $positions['display_in_view'] ?? null
            );
        }

        foreach ($attributes->all(ActionButtonDisplay::class) as $attribute) {
            $button = $buttons[$attribute->buttonAction] ?? new ButtonDisplay();
            $buttons[$attribute->buttonAction] = new ButtonDisplay(
                $attribute->displayOnGrid ?? $button->inGrid,
                $attribute->displayOnCreate ?? $button->inCreate,
                $attribute->displayOnEdit ?? $button->inEdit,
                $attribute->displayOnView ?? $button->inView
            );
        }

        return $buttons;
    }

    /**
     * @return array<string, ActionRouteDefinition>
     */
    private function buildRoutes(AttributeList $attributes): array
    {
        $routes = [];
        foreach ($attributes->all(ActionRoute::class) as $attribute) {
            $routes[$attribute->action] = new ActionRouteDefinition(
                $attribute->route ?? $attribute->action,
                $attribute->parameters
            );
        }

        return $routes;
    }

    /**
     * @return array<string, class-string>
     */
    private function buildFormTypes(AttributeList $attributes): array
    {
        $types = [];
        foreach ($attributes->all(ActionFormType::class) as $attribute) {
            $types = array_fill_keys($attribute->actions, $attribute->formType) + $types;
        }

        return $types;
    }

    /**
     * @return non-empty-list<int>
     */
    private function buildPageLimits(?PageLimits $attribute): array
    {
        $limits = array_values(array_filter($attribute->value ?? [], static fn(int $limit): bool => $limit > 0));

        return $limits === [] ? $this->configuration->getPaginationLimits() : $limits;
    }

    private function buildHtmlClasses(?HtmlClass $attribute): HtmlClasses
    {
        return $attribute === null ? new HtmlClasses() : new HtmlClasses(
            $attribute->table,
            $attribute->thead,
            $attribute->tfoot,
            $attribute->tbody,
            $attribute->theadBtn,
            $attribute->tbodyBtn,
            $attribute->tfootBtn,
            $attribute->theadLink,
            $attribute->theadLinkActive,
            $attribute->theadBtnActive,
            $attribute->actionColumn,
            $attribute->massActionColumn,
            $attribute->actionColumnHeader,
            $attribute->massActionColumnHeader,
            $attribute->actionColumnValue,
            $attribute->massActionColumnValue
        );
    }

    private function guessTitle(ClassMetadata $metadata): ?string
    {
        if (!$this->configuration->showEntityTitle()) {
            return null;
        }

        return u($metadata->getName())
            ->afterLast('\\')
            ->snake()
            ->replace('_', ' ')
            ->title(true)
            ->toString();
    }
}
