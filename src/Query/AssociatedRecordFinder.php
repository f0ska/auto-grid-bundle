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

namespace F0ska\AutoGridBundle\Query;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Definition\EntityIdentifier;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;

/**
 * Finds the associated entities that a request value names.
 *
 * @internal
 */
final class AssociatedRecordFinder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly QueryBuilderHelper $helper
    ) {
    }

    /**
     * @param list<string> $ids String forms of identifiers; one without an entity is skipped.
     *
     * @return list<object>
     *
     * @throws InvalidGridParameterException if an id is malformed
     */
    public function find(EntityIdentifier $identifier, array $ids): array
    {
        $unitOfWork = $this->entityManager->getUnitOfWork();
        $rootClass = $this->entityManager->getClassMetadata($identifier->entityClass)->rootEntityName;
        $entities = $missing = [];
        foreach ($ids as $id) {
            $value = $identifier->parse($id, $this->entityManager);
            $entity = $unitOfWork->tryGetById([$value], $rootClass);
            if ($entity instanceof $identifier->entityClass) {
                $entities[] = $entity;
            } else {
                $missing[] = $value;
            }
        }
        if ($missing === []) {
            return $entities;
        }

        $builder = $this->entityManager->createQueryBuilder()->select('e')->from($identifier->entityClass, 'e');
        $path = 'e.' . $identifier->property;
        $builder->where(sprintf('%s IN (%s)', $path, $this->helper->bindFor($builder, $path, $missing, true)));

        return [...$entities, ...$builder->getQuery()->getResult()];
    }
}
