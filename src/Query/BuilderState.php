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

use ArrayObject;

/**
 * What the bundle knows about one query builder.
 *
 * An association path contains the names of associations from the root entity on, such as "author.company".
 *
 * @internal
 */
final class BuilderState
{
    /** @var array<string, string> Aliases that the bundle joined on the builder, by association path. */
    public array $joins = [];

    /** @var array<string, string> Those of the joins that never multiply the records. */
    public array $toOneJoins = [];

    /**
     * @param NameSequence $names Shared by all builders of one query.
     * @param ArrayObject<string, string> $aliases Aliases by association path, shared by the builders whose parts
     *     become parts of the same query level.
     */
    public function __construct(
        public readonly NameSequence $names,
        public readonly ArrayObject $aliases = new ArrayObject()
    ) {
    }
}
