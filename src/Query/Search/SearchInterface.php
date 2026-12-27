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

namespace F0ska\AutoGridBundle\Query\Search;

use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;

interface SearchInterface
{
    /**
     * Restricts the builder to the records that match the term.
     *
     * The builder selects the grid entity and belongs to this call; read its root alias from it. It may get parameters,
     * joins and an order, which precedes the order of the grid and names only fields of the grid entity and to-one
     * paths of resolvePath(), such as the position of the identifier in the result of a search engine. A condition
     * on a to-many association concerns an associated record of its own. The method may be called several times for one
     * request with other aliases, so it must not change anything but the builder.
     *
     * @param list<string> $fields Configured search fields that the user may search and has chosen.
     */
    public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void;
}
