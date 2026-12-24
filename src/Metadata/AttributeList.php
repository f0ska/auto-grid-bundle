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

namespace F0ska\AutoGridBundle\Metadata;

use F0ska\AutoGridBundle\Attribute\AttributeInterface;

/**
 * Attributes of one class or property, in which a subclass acts as its parent attribute.
 *
 * @internal
 */
final readonly class AttributeList
{
    private const string BUNDLE_NAMESPACE = 'F0ska\\AutoGridBundle\\Attribute\\';

    /**
     * @param list<AttributeInterface> $attributes
     */
    public function __construct(private array $attributes = [])
    {
    }

    /**
     * Returns the attribute that applies: the last one if there are several.
     *
     * @template T of AttributeInterface
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    public function get(string $class): ?AttributeInterface
    {
        $attributes = $this->all($class);

        return $attributes === [] ? null : $attributes[array_key_last($attributes)];
    }

    /**
     * @template T of AttributeInterface
     *
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    public function all(string $class): array
    {
        return array_values(array_filter(
            $this->attributes,
            static fn(AttributeInterface $attribute): bool => $attribute instanceof $class
        ));
    }

    /**
     * @return list<AttributeInterface>
     */
    public function ofApplication(): array
    {
        return array_values(array_filter(
            $this->attributes,
            static fn(AttributeInterface $attribute): bool => !str_starts_with($attribute::class, self::BUNDLE_NAMESPACE)
        ));
    }

    /**
     * @param list<AttributeInterface> $attributes
     */
    public function with(array $attributes): self
    {
        return new self([...$this->attributes, ...$attributes]);
    }
}
