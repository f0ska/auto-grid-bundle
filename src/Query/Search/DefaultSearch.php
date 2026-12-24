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

/**
 * Finds records in which one of the fields contains the term.
 */
final class DefaultSearch implements SearchInterface
{
    public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        $expressions = [];
        foreach ($fields as $field) {
            $expressions[] = $builder->like($builder->resolvePath($field), $term);
        }

        if ($expressions !== []) {
            $builder->andWhere($builder->expr()->orX(...$expressions));
        }
    }
}
