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

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldsetDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * @internal
 */
final class FieldsetService
{
    public function __construct(private readonly GridAccess $access)
    {
    }

    /**
     * @return array{defined: array<string, FieldsetDefinition>, not_defined: list<string>}
     */
    public function build(GridContext $grid): array
    {
        $allowedFields = [];
        foreach ($grid->fields as $field) {
            if ($this->access->isFieldGranted($grid, $field, $grid->action)) {
                $allowedFields[] = $field->name;
            }
        }

        $fieldsets = [];
        $fieldsWithoutFieldset = $allowedFields;
        foreach ($grid->definition->fieldsets as $code => $fieldset) {
            $fields = array_values(array_intersect($fieldset->fields, $allowedFields));
            if ($fields !== []) {
                $fieldsets[$code] = $fieldset->with(fields: $fields);
                $fieldsWithoutFieldset = array_diff($fieldsWithoutFieldset, $fields);
            }
        }

        return [
            'defined' => $fieldsets,
            'not_defined' => array_values($fieldsWithoutFieldset),
        ];
    }
}
