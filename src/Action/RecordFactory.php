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

namespace F0ska\AutoGridBundle\Action;

use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Creates records of a grid.
 */
final class RecordFactory
{
    public function __construct(private readonly PropertyAccessorInterface $propertyAccessor)
    {
    }

    /**
     * Creates an unsaved record with the values that the scope of the grid fixes.
     */
    public function create(GridContext $grid): object
    {
        $entity = new ($grid->definition->entityClass)();
        foreach ($grid->scope->context as $field => $value) {
            $this->propertyAccessor->setValue($entity, $field, $value);
        }

        return $entity;
    }
}
