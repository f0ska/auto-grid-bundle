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

namespace F0ska\AutoGridBundle\Definition;

final readonly class ActionRouteDefinition
{
    /**
     * @param string $route Route name without the prefix of the grid.
     * @param string[] $parameters Names of parameters to take from the request or from the factory.
     */
    public function __construct(
        public string $route,
        public array $parameters = []
    ) {
    }
}
