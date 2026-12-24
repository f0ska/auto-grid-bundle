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

namespace F0ska\AutoGridBundle\Query;

use Doctrine\ORM\Query\Parameter;

/**
 * Condition or order with the joins and parameters that it names.
 *
 * @internal
 */
final readonly class DqlFragment
{
    /**
     * @param list<string> $paths To-one association paths that the query must join.
     * @param array<array-key, Parameter> $parameters By name.
     */
    public function __construct(
        public string $dql,
        public array $paths = [],
        public array $parameters = []
    ) {
    }
}
