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

enum FieldKind
{
    /** Mapped field of the grid entity. */
    case Scalar;

    /** Mapped association of the grid entity. */
    case Association;

    /** Mapped field of an associated entity. */
    case AssociatedSubfield;

    /** Property without mapping, of the grid entity or of an associated entity. */
    case Virtual;
}
