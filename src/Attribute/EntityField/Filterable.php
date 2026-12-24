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

#[Attribute(Attribute::TARGET_PROPERTY)]
class Filterable implements AttributeInterface
{
    /**
     * @param bool $enabled Enable or disable filtering for this field.
     * @param string|null $condition Filter condition class (implements FilterConditionInterface). Auto-guessed if null.
     * @param string|null $formType Override the filter form type. Auto-guessed if null.
     * @param array<string, mixed> $formOptions Override the filter form options.
     * @param string[] $additionalFields Additional mapped fields searched by this visible filter.
     */
    public function __construct(
        public readonly bool $enabled = true,
        public readonly ?string $condition = null,
        public readonly ?string $formType = null,
        public readonly array $formOptions = [],
        public readonly array $additionalFields = []
    ) {
    }
}
