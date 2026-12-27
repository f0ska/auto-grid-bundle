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
 * Directions by field name; null as a direction removes the field from the order in a URL.
 *
 * @internal
 */
final class OrderParameter implements ActionParameterInterface
{
    /**
     * @return array<string, string|null>
     */
    public function normalize(mixed $value, GridContext $grid): array
    {
        if (!is_array($value) || empty($value)) {
            throw new InvalidGridParameterException('Invalid request parameter: order must be a non-empty array');
        }

        foreach ($value as $field => $direction) {
            if (!is_string($field)) {
                throw new InvalidGridParameterException('Invalid request parameter: order field must be a string');
            }
            if (!in_array($direction, ['asc', 'desc', null], true)) {
                throw new InvalidGridParameterException(sprintf(
                    'Invalid request parameter: invalid order direction for "%s"',
                    $field
                ));
            }
        }

        return $value;
    }
}
