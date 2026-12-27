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

namespace F0ska\AutoGridBundle\Attribute;

use Attribute;
use F0ska\AutoGridBundle\Exception\InvalidGridIdException;

use function Symfony\Component\String\u;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
class Permission implements AttributeInterface
{
    /** Action code in snake case. */
    public readonly ?string $action;

    /**
     * @param string|null $action All actions if null.
     * @param mixed $role Security attribute; the rule is inverted for users without it.
     * @param string|null $gridId All grids if null.
     */
    public function __construct(
        ?string $action = null,
        public readonly bool $allow = true,
        public readonly mixed $role = null,
        public readonly ?string $gridId = null
    ) {
        if ($gridId !== null) {
            InvalidGridIdException::check($gridId);
        }
        $this->action = $action === null ? null : u($action)->snake()->toString();
    }
}
