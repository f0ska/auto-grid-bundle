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

namespace F0ska\AutoGridBundle\Query\Filter;

use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;

final class ContainsCondition implements FilterConditionInterface
{
    public function buildExpression(
        RecordQueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed {
        $texts = is_array($value) ? array_values($value) : [$value];
        if ($texts === []) {
            return null;
        }

        return implode(' OR ', array_map(
            static fn(mixed $text): string => $builder->like($path, (string) $text),
            $texts
        ));
    }
}
