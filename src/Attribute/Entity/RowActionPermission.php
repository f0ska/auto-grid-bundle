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
use InvalidArgumentException;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class RowActionPermission implements AttributeInterface
{
    public const Allow = 'allow';
    public const Deny = 'deny';

    /**
     * @param string $attribute Security attribute that a voter decides for a record.
     * @param string[] $actions Action codes that need the attribute.
     * @param string $effect Whether a positive answer allows or denies the actions.
     * @param bool $withContext Whether the voter receives an Access\RowAction instead of the entity.
     */
    public function __construct(
        public readonly string $attribute,
        public readonly array $actions,
        public readonly string $effect = self::Allow,
        public readonly bool $withContext = false
    ) {
        if (!in_array($effect, [self::Allow, self::Deny], true)) {
            throw new InvalidArgumentException(sprintf('Unknown row action permission effect "%s".', $effect));
        }
    }
}
