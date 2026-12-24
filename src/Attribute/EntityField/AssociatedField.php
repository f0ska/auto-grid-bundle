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

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
class AssociatedField implements AttributeInterface
{
    /**
     * @param list<AttributeInterface> $options Field attributes that apply to the associated field.
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $label = null,
        public readonly ?int $position = null,
        public readonly ?bool $canFilter = null,
        public readonly ?bool $canSort = null,
        public readonly array $options = []
    ) {
    }
}
