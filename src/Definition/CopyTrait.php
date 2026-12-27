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
 * Copies an immutable definition whose properties equal its constructor arguments.
 *
 * @internal
 */
trait CopyTrait
{
    /**
     * Returns a copy with other values, named as the constructor arguments; the copy is checked as a new definition.
     */
    public function with(mixed ...$changes): self
    {
        return new self(...[...get_object_vars($this), ...$changes]);
    }
}
