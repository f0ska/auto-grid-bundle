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

use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * @internal
 */
final class RedirectParameter implements ActionParameterInterface
{
    public function normalize(mixed $value, GridContext $grid): string
    {
        if (is_string($value) && !empty($value)) {
            return $value;
        }

        throw new InvalidGridParameterException('Invalid request parameter: redirect must be a non-empty string');
    }
}
