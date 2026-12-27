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
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use InvalidArgumentException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;

/**
 * @internal
 */
final class AttributeReader
{
    /**
     * Reads the attributes of the class itself, without those of its parents.
     */
    public function readClass(ReflectionClass $class): AttributeList
    {
        return $this->read($class, $class->getName(), null, AttributeInterface::class);
    }

    /**
     * Reads the attributes of all properties from the classes that declare them, including private ones of parents.
     *
     * @param class-string<AttributeInterface> $type Type of the attributes to read.
     *
     * @return array<string, AttributeList> By property name, in the order of declaration.
     */
    public function readProperties(ReflectionClass $class, string $type = AttributeInterface::class): array
    {
        $attributes = [];
        for ($declaring = $class; $declaring !== false; $declaring = $declaring->getParentClass()) {
            foreach ($declaring->getProperties() as $property) {
                if ($property->getDeclaringClass()->getName() === $declaring->getName()) {
                    $name = $property->getName();
                    $attributes[$name] ??= $this->read($property, $declaring->getName(), $name, $type);
                }
            }
        }

        return $attributes;
    }

    /**
     * @param class-string<AttributeInterface> $type
     */
    private function read(
        ReflectionClass|ReflectionProperty $source,
        string $class,
        ?string $property,
        string $type
    ): AttributeList {
        try {
            return new AttributeList(array_map(
                static fn(ReflectionAttribute $attribute): object => $attribute->newInstance(),
                $source->getAttributes($type, ReflectionAttribute::IS_INSTANCEOF)
            ));
        } catch (InvalidArgumentException $exception) {
            throw new InvalidDefinitionException($class, $property, $exception->getMessage(), $exception);
        }
    }
}
