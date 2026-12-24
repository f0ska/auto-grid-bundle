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

use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\QueryBuilderHelper;

/**
 * Compares with the values "from" and "to", each of which may be missing.
 */
final class RangeCondition implements FilterConditionInterface
{
    public function __construct(private readonly QueryBuilderHelper $helper)
    {
    }

    public function buildExpression(
        QueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed {
        $expressions = [];
        foreach (['from' => '>=', 'to' => '<='] as $limit => $operator) {
            if (($value[$limit] ?? '') !== '') {
                $parameter = $this->helper->bindFor($builder, $path, $value[$limit]);
                $expressions[] = sprintf('%s %s %s', $path, $operator, $parameter);
            }
        }

        return $expressions === [] ? null : implode(' AND ', $expressions);
    }
}
