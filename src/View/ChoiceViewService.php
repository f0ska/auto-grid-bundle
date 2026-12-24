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

namespace F0ska\AutoGridBundle\View;

use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\View\Helper\ChoiceHelper;
use F0ska\AutoGridBundle\View\Helper\FieldValueHelper;

final class ChoiceViewService implements ViewServiceInterface
{
    public function __construct(
        private readonly FieldValueHelper $fieldValueHelper,
        private readonly ChoiceHelper $choiceHelper
    ) {
    }

    public function prepare(object $entity, FieldDefinition $field, GridContext $grid): array
    {
        $value = $this->fieldValueHelper->getValue($entity, $field);

        return [
            'value'  => $value,
            'labels' => $this->choiceHelper->getLabels($value, $field, $grid),
            'values' => $this->choiceHelper->getValues($value, $field, $grid),
        ];
    }
}
