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

namespace F0ska\AutoGridBundle\Access;

use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Subject of a security check for a row action rule that asks for the context.
 */
final readonly class RowAction
{
    public function __construct(
        public string $action,
        public object $entity,
        public GridContext $grid
    ) {
    }
}
