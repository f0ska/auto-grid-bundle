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

final readonly class HtmlClasses
{
    use CopyTrait;

    public function __construct(
        public ?string $table = null,
        public ?string $thead = null,
        public ?string $tfoot = null,
        public ?string $tbody = null,
        public ?string $theadBtn = null,
        public ?string $tbodyBtn = null,
        public ?string $tfootBtn = null,
        public ?string $theadLink = null,
        public ?string $theadLinkActive = null,
        public ?string $theadBtnActive = null,
        public ?string $actionColumn = null,
        public ?string $massActionColumn = null,
        public ?string $actionColumnHeader = null,
        public ?string $massActionColumnHeader = null,
        public ?string $actionColumnValue = null,
        public ?string $massActionColumnValue = null
    ) {
    }
}
