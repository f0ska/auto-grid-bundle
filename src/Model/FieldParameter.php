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

namespace F0ska\AutoGridBundle\Model;

use F0ska\AutoGridBundle\Definition\FieldDefinition;

/**
 * Field of a grid in a request.
 */
class FieldParameter
{
    public readonly string $name;
    public bool $canFilter = false;
    public bool $canSort = false;
    public bool $canEdit = false;
    /** @var array<string, bool> By action code. */
    public array $permissions = [];
    public array $view = [];
    public ?Parameters $parameters = null;

    public function __construct(public FieldDefinition $definition)
    {
        $this->name = $definition->name;
    }
}
