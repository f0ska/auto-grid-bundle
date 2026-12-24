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
use F0ska\AutoGridBundle\Model\Parameters;
use LogicException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

class EntityBuilder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GridQueryBuilder $queryBuilder,
        private readonly PropertyAccessorInterface $propertyAccessor
    ) {
    }

    public function getNewEntity(Parameters $parameters): object
    {
        $class = $parameters->definition->entityClass;
        $entity = new $class();
        $this->applyContextDefaults($entity, $parameters);

        return $entity;
    }

    public function loadEntity(Parameters $parameters): object
    {
        if (empty($parameters->request['id'])) {
            throw new GridEntityNotFoundException();
        }
        $entity = $this->findEntity($parameters);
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

    private function applyContextDefaults(object $entity, Parameters $parameters): void
    {
        if (empty($parameters->query['context'])) {
            return;
        }

        foreach ($parameters->query['context'] as $field => $value) {
            $this->propertyAccessor->setValue($entity, $field, $value);
        }
    }

    private function findEntity(Parameters $parameters): ?object
    {
        $entityId = $parameters->request['id'] ?? null;
        $class = $parameters->definition->entityClass;
        $repository = $this->entityManager->getRepository($class);
        $entity = $repository->find($entityId);
        if ($this->shouldLoadEntityWithQueryScope($parameters)) {
            $query = $this->queryBuilder->buildEntityQuery($parameters, $entity);
            return $this->queryBuilder->getOneOrNullHydratedResult($query, $parameters);
        }
        return $entity;
    }

    private function shouldLoadEntityWithQueryScope(Parameters $parameters): bool
    {
        return !empty($parameters->query['expression'])
            || $parameters->getDqlFields() !== []
            || !empty($parameters->query['context']);
    }
}
