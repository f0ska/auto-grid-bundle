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
 * Single-field identifier of an entity.
 */
final readonly class EntityIdentifier
{
    /**
     * @param class-string $entityClass
     * @param string $type Doctrine type of the value; for an identifier that is an association, of the target's value.
     */
    public function __construct(
        public string $entityClass,
        public string $property,
        public string $type
    ) {
    }
}
