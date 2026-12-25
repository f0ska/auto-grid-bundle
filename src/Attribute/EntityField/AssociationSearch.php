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

namespace F0ska\AutoGridBundle\Attribute\EntityField;

use Attribute;
use F0ska\AutoGridBundle\Attribute\AttributeInterface;

/**
 * Lets the user search the associated records on the server instead of choosing from a list of all.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class AssociationSearch implements AttributeInterface
{
    /**
     * @param string $field Field of the associated entity that is searched; it also orders the result by default.
     * @param class-string|null $service Search service (implements SearchInterface) for the associated entity. The
     *     bundled search is used if null.
     */
    public function __construct(
        public readonly string $field,
        public readonly ?string $service = null
    ) {
    }
}
