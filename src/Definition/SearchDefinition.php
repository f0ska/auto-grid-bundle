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

final readonly class SearchDefinition
{
    use CopyTrait;

    /**
     * @param non-empty-list<string> $fields
     * @param string $service Service id of the search service.
     */
    public function __construct(
        public array $fields,
        public string $service,
        public int $minLength = 1,
        public int $maxLength = 255,
        public bool $fieldSelector = false
    ) {
    }
}
