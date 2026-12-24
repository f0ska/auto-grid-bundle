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
 * Access to the attributes of the application.
 *
 * @internal
 */
trait AttributeListTrait
{
    /**
     * Returns the last attribute of the class or of its subclasses.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    public function getAttribute(string $class): ?object
    {
        $attributes = $this->getAttributes($class);

        return $attributes === [] ? null : $attributes[array_key_last($attributes)];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    public function getAttributes(string $class): array
    {
        return array_values(array_filter(
            $this->attributes,
            static fn(object $attribute): bool => $attribute instanceof $class
        ));
    }
}
