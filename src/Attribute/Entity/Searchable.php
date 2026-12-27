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

namespace F0ska\AutoGridBundle\Attribute\Entity;

use Attribute;
use F0ska\AutoGridBundle\Attribute\AttributeInterface;

#[Attribute(Attribute::TARGET_CLASS)]
class Searchable implements AttributeInterface
{
    /**
     * @param string[] $fields
     * @param class-string|null $service The bundled search is used if null.
     */
    public function __construct(
        public readonly array $fields,
        public readonly ?string $service = null,
        public readonly int $minLength = 1,
        public readonly int $maxLength = 255,
        public readonly bool $fieldSelector = false
    ) {
    }
}
