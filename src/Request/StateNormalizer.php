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
use F0ska\AutoGridBundle\Grid\GridState;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

/**
 * Applies the action parameters to the values of a request.
 *
 * @internal
 */
final class StateNormalizer
{
    public function __construct(
        #[AutowireLocator('autogrid.action.parameter', indexAttribute: 'key')]
        private readonly ContainerInterface $parameters
    ) {
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @throws InvalidGridParameterException if a parameter is unknown or malformed
     */
    public function createState(array $values, GridContext $grid): GridState
    {
        $state = [];
        foreach ($values as $name => $value) {
            if (!$this->isKnown($name)) {
                throw new InvalidGridParameterException(
                    sprintf('Invalid request parameter: unknown parameter "%s"', $name)
                );
            }
            $state[$name] = $this->normalize($name, $value, $grid);
        }

        return new GridState($state);
    }

    /**
     * Normalises the changes of a URL to be generated; unknown parameters are left out, null removes a value.
     *
     * @param array<array-key, mixed> $changes
     *
     * @return array<string, mixed>
     */
    public function normalizeChanges(array $changes, GridContext $grid): array
    {
        $normalized = [];
        foreach ($changes as $name => $value) {
            if ($this->isKnown($name)) {
                $normalized[$name] = $value === null ? null : $this->normalize($name, $value, $grid);
            }
        }

        return $normalized;
    }

    public function normalize(string $name, mixed $value, GridContext $grid): mixed
    {
        return $this->parameters->get($name)->normalize($value, $grid);
    }

    private function isKnown(int|string $name): bool
    {
        return is_string($name) && $this->parameters->has($name);
    }
}
