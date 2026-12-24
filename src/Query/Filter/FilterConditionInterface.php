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

interface FilterConditionInterface
{
    /**
     * Builds the restriction of one filter; it may set parameters of the builder.
     *
     * @param string $path DQL path to compare, of the field or of one of its additional filter fields.
     * @param FieldDefinition $field Field whose filter has the value.
     *
     * @return mixed DQL expression, or null for no restriction.
     */
    public function buildExpression(
        QueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed;
}
