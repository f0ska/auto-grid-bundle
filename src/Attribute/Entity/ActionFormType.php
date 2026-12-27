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

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class ActionFormType implements AttributeInterface
{
    /**
     * @param class-string $formType
     * @param string[] $actions
     */
    public function __construct(
        public readonly string $formType,
        public readonly array $actions = ['create', 'edit']
    ) {
    }
}
