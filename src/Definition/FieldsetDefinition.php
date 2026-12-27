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

final readonly class FieldsetDefinition
{
    use CopyTrait;

    /**
     * @param list<string> $fields
     */
    public function __construct(
        public string $name,
        public string $class = '',
        public array $fields = []
    ) {
    }
}
