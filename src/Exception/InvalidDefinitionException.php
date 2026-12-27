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

use LogicException;
use Throwable;

/**
 * Developer configuration of an entity or a field that cannot work.
 */
class InvalidDefinitionException extends LogicException
{
    public function __construct(string $entityClass, ?string $field, string $reason, ?Throwable $previous = null)
    {
        parent::__construct(
            $field === null
                ? sprintf('Invalid grid definition of "%s": %s', $entityClass, $reason)
                : sprintf('Invalid grid definition of field "%s" of "%s": %s', $field, $entityClass, $reason),
            previous: $previous
        );
    }
}
