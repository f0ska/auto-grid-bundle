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

interface FilterConditionInterface
{
    /**
     * Builds the restriction of one filter.
     *
     * The builder selects the grid entity and belongs to this call; read its root alias from it. It may get parameters,
     * joins and an order, which precedes the order of the grid and names only fields of the grid entity and to-one
     * paths of resolvePath(). A condition on a to-many association concerns an associated record of its own. The
     * method may be called several times for one request with other aliases, so it must not change anything but the
     * builder.
     *
     * @param string $path DQL path to compare, of the field or of one of its additional filter fields.
     * @param FieldDefinition $field Field whose filter has the value.
     *
     * @return mixed DQL expression, or null for no restriction.
     */
    public function buildExpression(
        RecordQueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed;
}
