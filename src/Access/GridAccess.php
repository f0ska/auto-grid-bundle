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

namespace F0ska\AutoGridBundle\Access;

use F0ska\AutoGridBundle\Attribute\Entity\ExportAction;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Definition\AssociationTarget;
use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use LogicException;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use WeakMap;

/**
 * Decides what the user may do with the actions, records and fields of a grid.
 *
 * @internal
 */
final class GridAccess
{
    /** @var WeakMap<object, WeakMap<object, array<string, bool>>> Decisions by main request and by their subject. */
    private WeakMap $decisions;

    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly RequestStack $requestStack,
        #[AutowireLocator('autogrid.action', indexAttribute: 'key')]
        private readonly ContainerInterface $actions
    ) {
        $this->decisions = new WeakMap();
    }

    /**
     * Whether an action is allowed in the grid and, if a record is given, for this record.
     *
     * The code does not need a registered action, so templates and extension code can use codes of their own.
     */
    public function isGranted(GridContext $grid, string $action, ?object $entity = null): bool
    {
        $isGranted = $this->decide(
            $grid->definition,
            $action . '|' . $grid->id,
            fn(): bool => $this->decideAction($grid->definition, $action, $grid->id)
        );

        return $isGranted && ($entity === null || $this->isRowGranted($grid, $action, $entity));
    }

    /**
     * Whether a request may choose the action: it is registered and allowed.
     */
    public function isRequestGranted(GridContext $grid, string $action, ?object $entity = null): bool
    {
        return $this->actions->has($action) && $this->isGranted($grid, $action, $entity);
    }

    /**
     * Whether the user may choose a mass or export action.
     */
    public function isSelectable(MassAction|ExportAction $action): bool
    {
        return $action->role === null || $this->decide(
            $action,
            '',
            fn(): bool => $this->authorizationChecker->isGranted($action->role)
        );
    }

    /**
     * Whether the rules of a field allow an action, without regard to the action itself.
     */
    public function isFieldGranted(GridContext $grid, FieldDefinition $field, string $action): bool
    {
        if ($action === 'create' && $field->fieldMapping?->notInsertable) {
            return false;
        }
        if ($action === 'edit' && $field->fieldMapping?->notUpdatable) {
            return false;
        }

        return $this->resolveField($field, $field->permissions, $action, $grid->id, $field->allowedByDefault);
    }

    /**
     * Whether the user sees the field in the grid or on the page of a record.
     */
    public function isReadable(GridContext $grid, FieldDefinition $field): bool
    {
        return $this->isUsable($grid, $field, $field->permissions, $field->allowedByDefault);
    }

    /**
     * Whether a form may change the field.
     */
    public function isEditable(GridContext $grid, FieldDefinition $field): bool
    {
        return $field->editable && !$this->isFixed($grid, $field);
    }

    /**
     * Whether the scope of the grid fixes the value of the field.
     */
    public function isFixed(GridContext $grid, FieldDefinition $field): bool
    {
        foreach (array_keys($grid->scope->context) as $path) {
            if (in_array(str_replace('.', ':', (string) $path), [$field->name, $field->parent], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the user may filter by the field.
     *
     * @param string|null $operation "filter" or "advanced_filter"; one of them is enough if null.
     */
    public function isFilterable(GridContext $grid, FieldDefinition $field, ?string $operation = null): bool
    {
        return $field->filter !== null
            && !$this->isFixed($grid, $field)
            && $this->isComparable($grid, $field, $operation);
    }

    /**
     * Whether a filter may compare the field, also as an additional field of the filter of another field.
     *
     * @param string|null $operation "filter" or "advanced_filter"; one of them is enough if null.
     */
    public function isComparable(GridContext $grid, FieldDefinition $field, ?string $operation = null): bool
    {
        $operations = $operation === null ? ['filter', 'advanced_filter'] : [$operation];

        return array_any($operations, fn(string $operation): bool => $this->isGranted($grid, $operation)
            && $this->isUsable($grid, $field, $field->permissions, $field->allowedByDefault, $operation));
    }

    /**
     * Whether the user may order the records by the field.
     */
    public function isSortable(GridContext $grid, FieldDefinition $field): bool
    {
        return $field->sortable && $this->isReadable($grid, $field);
    }

    /**
     * Returns the configured search fields that the user may search; empty if the search is not available.
     *
     * @return list<string>
     */
    public function getSearchFields(GridContext $grid): array
    {
        $search = $grid->definition->search;
        if ($search === null || !$this->isGranted($grid, 'search')) {
            return [];
        }

        return array_values(array_filter(
            $search->fields,
            fn(string $path): bool => $this->isSearchable($grid, $path)
        ));
    }

    private function isSearchable(GridContext $grid, string $path): bool
    {
        $field = $grid->definition->findField($path);
        if ($field !== null) {
            return $this->isUsable($grid, $field, $field->permissions, $field->allowedByDefault, 'search');
        }

        // A field of an associated entity that is no field of the grid.
        [$association, $property] = explode('.', str_replace(':', '.', $path), 2) + [1 => ''];
        $target = $grid->definition->fields[$association]->target ?? null;

        return $target !== null && $this->isUsable(
            $grid,
            $target,
            $target->permissions[$property] ?? [],
            $target->allowedByDefault,
            'search',
            $property
        );
    }

    /**
     * A field is usable in an operation when the user can read it, unless a rule names the operation.
     *
     * @param list<Permission> $rules
     */
    private function isUsable(
        GridContext $grid,
        FieldDefinition|AssociationTarget $subject,
        array $rules,
        bool $allowedByDefault,
        ?string $operation = null,
        string $property = ''
    ): bool {
        $hasOwnRule = $operation !== null && array_any(
            $rules,
            static fn(Permission $rule): bool => $rule->action === $operation
                && ($rule->gridId === null || $rule->gridId === $grid->id)
        );
        if ($hasOwnRule) {
            return $this->resolveField($subject, $rules, $operation, $grid->id, $allowedByDefault, $property);
        }

        return array_any(['grid', 'view'], fn(string $action): bool => $this->isGranted($grid, $action)
            && $this->resolveField($subject, $rules, $action, $grid->id, $allowedByDefault, $property));
    }

    /**
     * @param list<Permission> $rules
     */
    private function resolveField(
        FieldDefinition|AssociationTarget $subject,
        array $rules,
        string $action,
        string $gridId,
        bool $allowedByDefault,
        string $property = ''
    ): bool {
        return $this->decide(
            $subject,
            $action . '|' . $gridId . '|' . $property,
            fn(): bool => $this->resolve($rules, $action, $gridId, $allowedByDefault)
        );
    }

    private function decideAction(EntityDefinition $definition, string $action, string $gridId): bool
    {
        if ($action === 'create' && (new ReflectionClass($definition->entityClass))->isAbstract()) {
            return false;
        }
        $object = $this->actions->has($action) ? $this->actions->get($action) : null;
        if ($object instanceof RestrictableActionInterface && !$object->isRestrictable()) {
            return true;
        }

        return $this->resolve($definition->permissions, $action, $gridId, $definition->allowedByDefault);
    }

    /**
     * Whether the row action rules allow an action for a record, without regard to the action itself.
     */
    public function isRowGranted(GridContext $grid, string $action, object $entity): bool
    {
        foreach ($grid->definition->rowActionPermissions as $rule) {
            if (
                in_array($action, $rule->actions, true)
                && $this->askVoters($rule, $rule->withContext ? new RowAction($action, $entity, $grid) : $entity)
                    === ($rule->effect === RowActionPermission::Deny)
            ) {
                return false;
            }
        }

        return true;
    }

    private function askVoters(RowActionPermission $rule, object $subject): bool
    {
        $decision = new AccessDecision();
        /** @var list<mixed> $arguments Symfony 7.4 names the third argument only in a comment of the interface. */
        $arguments = [$rule->attribute, $subject, $decision];
        $isGranted = $this->authorizationChecker->isGranted(...$arguments);
        $hasVote = array_any(
            $decision->votes,
            static fn(Vote $vote): bool => $vote->result !== VoterInterface::ACCESS_ABSTAIN
        );
        if (!$hasVote) {
            // A mistyped attribute of a rule that denies would allow the action.
            throw new LogicException(sprintf(
                'No security voter votes on the attribute "%s" of a row action permission for "%s".',
                $rule->attribute,
                get_debug_type($subject)
            ));
        }

        return $isGranted;
    }

    /**
     * Applies the rules from the least to the most specific one.
     *
     * @param list<Permission> $rules
     */
    private function resolve(array $rules, string $action, string $gridId, bool $allowedByDefault): bool
    {
        if ($rules === []) {
            return $allowedByDefault;
        }

        $isAllowed = $allowedByDefault;
        foreach ([[null, null], [null, $gridId], [$action, null], [$action, $gridId]] as [$ruleAction, $ruleGridId]) {
            $rule = $this->findRule($rules, $ruleAction, $ruleGridId);
            if ($rule !== null) {
                // For a user without the role the result is the inverse of the "allow" flag:
                // allow=true for ROLE_ADMIN denies others, allow=false for ROLE_ADMIN grants others.
                $hasRole = $rule->role === null || $this->authorizationChecker->isGranted($rule->role);
                $isAllowed = $hasRole === $rule->allow;
            }
        }

        return $isAllowed;
    }

    /**
     * @param list<Permission> $rules
     */
    private function findRule(array $rules, ?string $action, ?string $gridId): ?Permission
    {
        return array_find(
            array_reverse($rules),
            static fn(Permission $rule): bool => $rule->action === $action && $rule->gridId === $gridId
        );
    }

    /**
     * Takes a decision that does not depend on a record once in a request.
     *
     * @param callable(): bool $decision
     */
    private function decide(object $subject, string $key, callable $decision): bool
    {
        $request = $this->requestStack->getMainRequest();
        if ($request === null) {
            return $decision();
        }

        /** @var WeakMap<object, array<string, bool>> $decisions */
        $decisions = $this->decisions[$request] ?? new WeakMap();
        $this->decisions[$request] = $decisions;
        $isGranted = $decisions[$subject][$key] ?? null;
        if ($isGranted === null) {
            $isGranted = $decision();
            $decisions[$subject] = [$key => $isGranted] + ($decisions[$subject] ?? []);
        }

        return $isGranted;
    }
}
