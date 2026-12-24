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

namespace F0ska\AutoGridBundle\Query;

/**
 * Numbers the aliases and parameters of one query, so the same query always has the same names.
 *
 * @internal
 */
final class NameSequence
{
    /** Contains "_", which the documented alias of a grid query, a class name in camel case, never does. */
    public const string PREFIX = 'autogrid_';

    public function __construct(private int $last = 0)
    {
    }

    public function next(): string
    {
        return self::PREFIX . ++$this->last;
    }
}
