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

final readonly class ColumnHtmlClasses
{
    use CopyTrait;

    /**
     * @param bool $override Whether the classes replace those of the theme.
     */
    public function __construct(
        public ?string $column = null,
        public ?string $header = null,
        public ?string $value = null,
        public bool $override = false
    ) {
    }
}
