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
use F0ska\AutoGridBundle\Query\QueryBuilderHelper;

/**
 * Finds records in which one of the fields contains the term.
 */
final class DefaultSearch implements SearchInterface
{
    public function __construct(private readonly QueryBuilderHelper $helper)
    {
    }

    public function apply(QueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        $expressions = [];
        foreach ($fields as $field) {
            $expressions[] = $this->helper->like($builder, $this->helper->resolvePath($builder, $field), $term);
        }

        if ($expressions !== []) {
            $builder->andWhere($builder->expr()->orX(...$expressions));
        }
    }
}
