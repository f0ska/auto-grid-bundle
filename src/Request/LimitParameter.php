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

namespace F0ska\AutoGridBundle\Request;

use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * @internal
 */
final class LimitParameter implements ActionParameterInterface
{
    use PositiveIntegerTrait;

    public function normalize(mixed $value, GridContext $grid): int
    {
        return $this->toPositiveInteger($value, 'limit');
    }
}
