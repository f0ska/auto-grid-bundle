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

namespace F0ska\AutoGridBundle\Grid;

/**
 * Route of the page that shows a grid, and what the controller gave for the routes of single actions.
 */
final readonly class GridRoute
{
    /**
     * @param array<string, mixed> $parameters
     * @param string|null $prefix Start of the names of action routes.
     * @param array<string, int|string> $prefixParameters Parameters of action routes.
     */
    public function __construct(
        public string $name = '',
        public array $parameters = [],
        public ?string $prefix = null,
        public array $prefixParameters = []
    ) {
    }
}
