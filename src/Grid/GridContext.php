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

namespace F0ska\AutoGridBundle\Grid;

use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldDefinition;

/**
 * One grid in one request.
 */
final readonly class GridContext
{
    /** @var array<string, FieldDefinition> Fields of the definition by name, in display order. */
    public array $fields;

    /** Title of the definition. */
    public ?string $title;

    /**
     * @param string $action Code of the action that the grid runs.
     * @param string $containerId Id of the HTML element that contains the grid.
     * @param array<array-key, mixed> $customization Data of extension code.
     * @param array<string, mixed> $initialParameters Values that the controller gave for the first page.
     * @param string|null $message Message of an error page.
     */
    public function __construct(
        public string $id,
        public string $action,
        public EntityDefinition $definition,
        public string $containerId = '',
        public GridScope $scope = new GridScope(),
        public GridState $state = new GridState(),
        public GridRoute $route = new GridRoute(),
        public GridMode $mode = GridMode::Default,
        public array $customization = [],
        public array $initialParameters = [],
        public ?string $message = null
    ) {
        $this->fields = $definition->fields;
        $this->title = $definition->title;
    }

    /**
     * Returns a copy with other values, named as the constructor arguments.
     */
    public function with(mixed ...$changes): self
    {
        $values = get_object_vars($this);
        unset($values['fields'], $values['title']);

        return new self(...[...$values, ...$changes]);
    }

    /**
     * Returns a copy with other values of the definition, such as title and fields, named as its constructor arguments.
     */
    public function withDefinition(mixed ...$changes): self
    {
        return $this->with(definition: $this->definition->with(...$changes));
    }
}
