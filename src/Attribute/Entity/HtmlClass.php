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
class HtmlClass implements AttributeInterface
{
    public function __construct(
        public readonly ?string $table = null,
        public readonly ?string $thead = null,
        public readonly ?string $tfoot = null,
        public readonly ?string $tbody = null,
        public readonly ?string $theadBtn = null,
        public readonly ?string $tbodyBtn = null,
        public readonly ?string $tfootBtn = null,
        public readonly ?string $theadLink = null,
        public readonly ?string $theadLinkActive = null,
        public readonly ?string $theadBtnActive = null,
        public readonly ?string $actionColumn = null,
        public readonly ?string $massActionColumn = null,
        public readonly ?string $actionColumnHeader = null,
        public readonly ?string $massActionColumnHeader = null,
        public readonly ?string $actionColumnValue = null,
        public readonly ?string $massActionColumnValue = null
    ) {
    }
}
