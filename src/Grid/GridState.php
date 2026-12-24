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

/**
 * Normalised values of a grid request, such as filter, order and page.
 */
final readonly class GridState
{
    /** @var array<string, mixed> By parameter name. */
    public array $values;

    /**
     * @param array<string, mixed> $values
     */
    public function __construct(array $values = [])
    {
        $this->values = array_filter($values, static fn(mixed $value): bool => $value !== null);
    }

    public function has(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->values[$name] ?? $default;
    }

    /**
     * Returns a copy with changed values.
     *
     * Null removes a value, an array is merged into the present one, and empty entries are left out.
     * Another filter or search starts at the first page, unless the changes name a page.
     *
     * @param array<string, mixed> $changes
     */
    public function with(array $changes): self
    {
        $values = $this->values;
        foreach ($changes as $name => $value) {
            if (is_array($value)) {
                $present = $values[$name] ?? [];
                $value = array_filter(
                    is_array($present) ? array_merge($present, $value) : $value,
                    $this->isFilled(...)
                );
            }
            $values[$name] = $value;
        }
        $values = array_filter($values, $this->isFilled(...));

        if (!isset($changes['page'])) {
            foreach (['filter', 'search'] as $name) {
                if (($values[$name] ?? null) !== ($this->values[$name] ?? null)) {
                    unset($values['page']);
                }
            }
        }

        return new self($values);
    }

    private function isFilled(mixed $value): bool
    {
        return $value !== null && $value !== '' && $value !== [];
    }
}
