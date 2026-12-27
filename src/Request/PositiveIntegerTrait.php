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

/**
 * @internal
 */
trait PositiveIntegerTrait
{
    private function toPositiveInteger(mixed $value, string $name): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer !== false ? $integer : throw new InvalidGridParameterException(
            sprintf('Invalid request parameter: %s must be a positive integer', $name)
        );
    }
}
