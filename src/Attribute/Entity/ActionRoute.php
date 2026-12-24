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
class ActionRoute implements AttributeInterface
{
    /**
     * @param string|null $route The action name is used if empty.
     * @param array<string> $parameters Names of parameters to take from the request or from the factory.
     */
    public function __construct(
        public readonly string $action,
        public readonly ?string $route = null,
        public readonly array $parameters = []
    ) {
    }
}
