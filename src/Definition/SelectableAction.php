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
 * Mass or export action that a user chooses from a list.
 */
final readonly class SelectableAction
{
    /**
     * @param bool $full Whether an export contains all records of the scope instead of those that the grid shows.
     */
    public function __construct(
        public string $name,
        public string $code,
        public ?string $role = null,
        public bool $full = false
    ) {
    }
}
