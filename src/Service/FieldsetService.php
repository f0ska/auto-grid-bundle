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

use F0ska\AutoGridBundle\Model\Parameters;

class FieldsetService
{
    public function build(Parameters $parameters): array
    {
        $allowedFields = [];
        foreach ($parameters->fields as $field) {
            if (!empty($field->permissions[$parameters->action])) {
                $allowedFields[] = $field->name;
            }
        }

        $fieldsets = [];
        $fieldsWithoutFieldset = $allowedFields;
        foreach ($parameters->definition->fieldsets as $code => $fieldset) {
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
