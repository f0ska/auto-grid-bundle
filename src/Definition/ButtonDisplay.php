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
 * Pages that show the button of an action; null if neither the entity nor the configuration decides.
 */
final readonly class ButtonDisplay
{
    use CopyTrait;

    public function __construct(
        public ?bool $inGrid = null,
        public ?bool $inCreate = null,
        public ?bool $inEdit = null,
        public ?bool $inView = null
    ) {
    }
}
