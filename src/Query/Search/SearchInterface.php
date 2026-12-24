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

use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;

interface SearchInterface
{
    /**
     * Restricts the builder to the records that match the term.
     *
     * @param list<string> $fields Configured search fields that the user may search and has chosen.
     */
    public function apply(QueryBuilder $builder, string $term, array $fields, GridContext $grid): void;
}
