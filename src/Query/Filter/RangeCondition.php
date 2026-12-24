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

/**
 * Compares with the values "from" and "to", each of which may be missing.
 */
final class RangeCondition implements FilterConditionInterface
{
    public function buildExpression(
        QueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed {
        $expressions = [];
        foreach (['from' => 'gte', 'to' => 'lte'] as $key => $comparison) {
            $limit = $value[$key] ?? '';
            if ($limit !== '') {
                $parameter = uniqid('param');
                $builder->setParameter($parameter, $limit);
                $expressions[] = $builder->expr()->$comparison($path, ':' . $parameter);
            }
        }

        return $expressions === [] ? null : $builder->expr()->andX(...$expressions);
    }
}
