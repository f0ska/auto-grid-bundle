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

use F0ska\AutoGridBundle\Exception\InvalidGridIdException;

/**
 * Permission of an action on an entity or a field; of equally specific rules the last one applies.
 */
final readonly class PermissionRule
{
    /**
     * @param string|null $action Action code, or null for all actions.
     * @param mixed $role Security attribute; the rule is inverted for users without it.
     * @param string|null $gridId Grid id, or null for all grids.
     */
    public function __construct(
        public ?string $action = null,
        public bool $allow = true,
        public mixed $role = null,
        public ?string $gridId = null
    ) {
        if ($gridId !== null) {
            InvalidGridIdException::check($gridId);
        }
    }
}
