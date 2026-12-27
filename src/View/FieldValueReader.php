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

namespace F0ska\AutoGridBundle\View;

use Doctrine\Common\Collections\Collection;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Exception\RenderException;
use Symfony\Component\PropertyAccess\Exception\ExceptionInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Reads the value of a field from a record; a field of several associated records gives their values as one text.
 *
 * @internal
 */
final class FieldValueReader
{
    public function __construct(private readonly PropertyAccessorInterface $propertyAccessor)
    {
    }

    public function read(object $entity, FieldDefinition $field): mixed
    {
        $owner = $field->parent === null ? $entity : $this->readProperty($entity, $field->parent);
        if ($owner instanceof Collection) {
            return implode(', ', $owner->map(fn(object $item): mixed => $this->readProperty($item, $field->property))->toArray());
        }

        return $owner === null ? null : $this->readProperty($owner, $field->property);
    }

    private function readProperty(object $object, string $property): mixed
    {
        try {
            return $this->propertyAccessor->getValue($object, $property);
        } catch (ExceptionInterface $exception) {
            throw new RenderException(
                sprintf('Invalid property "%s" in class "%s"', $property, get_class($object)),
                previous: $exception
            );
        }
    }
}
