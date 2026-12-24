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

use F0ska\AutoGridBundle\Definition\RowActionRule;
use F0ska\AutoGridBundle\RowActionPermission\RowActionPermissionRegistry;
use F0ska\AutoGridBundle\Model\Parameters;

class RowActionPermissionService
{
    public function __construct(private readonly RowActionPermissionRegistry $registry)
    {
    }

    public function isGranted(string $action, object $entity, Parameters $parameters): bool
    {
        foreach ($this->getMatchingRules($action, $parameters) as $rule) {
            $result = $this->registry
                ->get($rule->service)
                ->isGranted($action, $entity, $parameters)
            ;

            if ($result === $rule->denies) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return RowActionRule[]
     */
    private function getMatchingRules(string $action, Parameters $parameters): array
    {
        return array_filter(
            $parameters->definition->rowActionRules,
            static fn(RowActionRule $rule): bool => in_array($action, $rule->actions, true)
        );
    }
}
