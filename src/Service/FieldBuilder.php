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

use F0ska\AutoGridBundle\Model\FieldParameter;
use F0ska\AutoGridBundle\Model\Parameters;

/**
 * Adds to the field definitions what depends on the user and the grid instance.
 */
class FieldBuilder
{
    public function __construct(private readonly PermissionService $permissionService)
    {
    }

    public function build(Parameters $parameters): void
    {
        foreach ($parameters->definition->fields as $name => $definition) {
            $field = new FieldParameter($definition);
            $field->parameters = $parameters;
            $field->permissions = $this->permissionService->getFieldPermissions($definition, $parameters->agId);
            if ($definition->fieldMapping?->notInsertable) {
                $field->permissions['create'] = false;
            }
            if ($definition->fieldMapping?->notUpdatable) {
                $field->permissions['edit'] = false;
            }

            $isInContext = array_key_exists(
                $definition->parent ?? $name,
                $parameters->query['context'] ?? []
            );
            $field->canSort = $definition->sortable;
            $field->canFilter = $definition->filter !== null && !$isInContext;
            $field->canEdit = $definition->editable && !$isInContext;

            $parameters->fields[$name] = $field;
        }
    }
}
