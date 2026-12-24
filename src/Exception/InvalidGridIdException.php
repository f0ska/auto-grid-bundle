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

namespace F0ska\AutoGridBundle\Exception;

use InvalidArgumentException;

class InvalidGridIdException extends InvalidArgumentException
{
    private const string PATTERN = '/^[A-Za-z0-9_-]+$/D';

    /**
     * @throws self if the value cannot be used verbatim in URLs, form names, event names and the session
     */
    public static function check(string $gridId): void
    {
        if (preg_match(self::PATTERN, $gridId) !== 1) {
            throw new self(sprintf(
                'Invalid grid id "%s": only ASCII letters, digits, "_" and "-" are allowed.',
                $gridId
            ));
        }
    }
}
