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
     * @param string $attribute Security attribute that a voter decides.
     * @param string[] $actions
     * @param bool $denies Whether a positive answer denies the action.
     * @param bool $withContext Whether the subject is a RowAction instead of the entity.
     */
    public function __construct(
        public string $attribute,
        public array $actions,
        public bool $denies = false,
        public bool $withContext = false
    ) {
    }
}
