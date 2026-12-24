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

namespace F0ska\AutoGridBundle\Builder;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Exception\GridEntityNotFoundException;
use F0ska\AutoGridBundle\Grid\GridContext;
use LogicException;

/**
 * Loads a record of a grid.
 *
 * @internal
 */
final class EntityBuilder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GridQueryBuilder $queryBuilder
    ) {
    }

    public function loadEntity(GridContext $grid): object
    {
        if (!$grid->state->has('id')) {
            throw new GridEntityNotFoundException();
        }
        $entity = $this->findEntity($grid);
        if (empty($entity)) {
            throw new GridEntityNotFoundException();
        }
        if (!method_exists($entity, 'getId')) {
            throw new LogicException('ID getter is missing');
        }
        if (!is_int($entity->getId())) {
            throw new LogicException('ID must be an integer');
        }
        return $entity;
    }

    private function findEntity(GridContext $grid): ?object
    {
        $entityId = $grid->state->get('id');
        $class = $grid->definition->entityClass;
        $repository = $this->entityManager->getRepository($class);
        $entity = $repository->find($entityId);
        if ($this->shouldLoadEntityWithQueryScope($grid)) {
            $query = $this->queryBuilder->buildEntityQuery($grid, $entity);
            return $this->queryBuilder->getOneOrNullHydratedResult($query, $grid);
        }
        return $entity;
    }

    private function shouldLoadEntityWithQueryScope(GridContext $grid): bool
    {
        return $grid->scope->expression !== null
            || $this->queryBuilder->getDqlFields($grid) !== []
            || $grid->scope->context !== [];
    }
}
