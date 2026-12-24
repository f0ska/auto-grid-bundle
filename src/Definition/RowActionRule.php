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

/**
 * Permission of actions that depends on the record.
 */
final readonly class RowActionRule
{
    /**
     * @param class-string $service
     * @param string[] $actions
     * @param bool $denies Whether a positive answer of the service denies the action.
     */
    public function __construct(
        public string $service,
        public array $actions,
        public bool $denies = false
    ) {
    }
}
