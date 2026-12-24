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

namespace F0ska\AutoGridBundle\Service;

use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\PermissionRule;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class PermissionService
{
    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ActionListService $actionListService
    ) {
    }

    /**
     * @return array<string, bool> By action code.
     */
    public function getEntityPermissions(EntityDefinition $definition, string $gridId): array
    {
        $permissions = [];
        foreach ($this->actionListService->getActions() as $action) {
            $code = $action->getCode();
            $permissions[$code] = !$action->isRestrictable()
                || $this->resolve($definition->permissions, $code, $gridId, $definition->allowedByDefault);
        }

        return $permissions;
    }

    /**
     * @return array<string, bool> By action code.
     */
    public function getFieldPermissions(FieldDefinition $field, string $gridId): array
    {
        $permissions = [];
        foreach ($this->actionListService->getActions() as $action) {
            if ($action->isRestrictable()) {
                $code = $action->getCode();
                $permissions[$code] = $this->resolve($field->permissions, $code, $gridId, $field->allowedByDefault);
            }
        }

        return $permissions;
    }

    /**
     * Applies the rules from the least to the most specific one.
     *
     * @param list<PermissionRule> $rules
     */
    private function resolve(array $rules, string $action, string $gridId, bool $allowedByDefault): bool
    {
        if ($rules === []) {
            return $allowedByDefault;
        }

        $isAllowed = $allowedByDefault;
        foreach ([[null, null], [null, $gridId], [$action, null], [$action, $gridId]] as [$ruleAction, $ruleGridId]) {
            $isAllowed = $this->isGranted($this->findRule($rules, $ruleAction, $ruleGridId), $isAllowed);
        }

        return $isAllowed;
    }

    /**
     * @param list<PermissionRule> $rules
     */
    private function findRule(array $rules, ?string $action, ?string $gridId): ?PermissionRule
    {
        return array_find(
            array_reverse($rules),
            static fn(PermissionRule $rule): bool => $rule->action === $action && $rule->gridId === $gridId
        );
    }

    private function isGranted(?PermissionRule $rule, bool $default): bool
    {
        if ($rule === null) {
            return $default;
        }

        // For a user without the role the result is the inverse of the "allow" flag:
        // allow=true for ROLE_ADMIN denies others, allow=false for ROLE_ADMIN grants others.
        return $rule->role === null || $this->authorizationChecker->isGranted($rule->role)
            ? $rule->allow
            : !$rule->allow;
    }
}
