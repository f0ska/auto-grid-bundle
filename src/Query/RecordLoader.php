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
use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\GridEntityNotFoundException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Loads single records inside the scope of a grid; the filter and the search of the request do not matter.
 */
final class RecordLoader
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GridQueryFactory $queries,
        private readonly GridAccess $access,
        private readonly VirtualFields $virtualFields,
        private readonly AssociationLoader $associations
    ) {
    }

    /**
     * Loads the record that the parameter "id" of the state names, under the rules of the action of the grid.
     *
     * @throws InvalidGridParameterException if the id is malformed
     * @throws GridEntityNotFoundException
     * @throws GridAccessDeniedException
     */
    public function load(GridContext $grid): object
    {
        $id = $grid->state->get('id') ?? throw new GridEntityNotFoundException();
        $builder = $this->createBuilder($grid, [$id]);
        $this->associations->join($builder, $grid);
        $entity = $this->virtualFields->execute($builder, $grid)[0] ?? throw new GridEntityNotFoundException();
        if (!$this->access->isGranted($grid, $grid->action, $entity)) {
            throw new GridAccessDeniedException();
        }

        return $entity;
    }

    /**
     * Returns the identifiers of the records for which the row rules allow every given action.
     *
     * @param list<string> $ids String forms of identifiers; one without a record in the scope is skipped.
     * @param string ...$actions Codes of actions.
     *
     * @return list<mixed> In the given order, as the PHP type of the identifier.
     *
     * @throws InvalidGridParameterException if an id is malformed
     *
     * @internal
     */
    public function findGrantedIdentifiers(GridContext $grid, array $ids, string ...$actions): array
    {
        $identifier = $grid->definition->identifier;
        $granted = [];
        $records = $ids === []
            ? []
            : $this->virtualFields->execute($this->createBuilder($grid, $ids), $grid);
        foreach ($records as $entity) {
            if (array_all($actions, fn(string $action): bool => $this->access->isRowGranted($grid, $action, $entity))) {
                $value = $identifier->read($entity, $this->entityManager);
                $granted[$identifier->format($value, $this->entityManager)] = $value;
            }
        }

        return array_values(array_intersect_key(array_replace(array_flip($ids), $granted), $granted));
    }

    /**
     * @param list<string> $ids
     */
    private function createBuilder(GridContext $grid, array $ids): RecordQueryBuilder
    {
        $builder = $this->queries->createScopeBuilder($grid);
        $this->virtualFields->select($builder, $grid);
        $identifier = $grid->definition->identifier;
        $path = $builder->getRootAliases()[0] . '.' . $identifier->property;
        $values = array_map(fn(string $id): mixed => $identifier->parse($id, $this->entityManager), $ids);
        $isSingle = count($values) === 1;
        $parameter = $identifier->bind($builder, $builder->createAlias(), $isSingle ? $values[0] : $values);
        $builder->andWhere(sprintf($isSingle ? '%s = %s' : '%s IN (%s)', $path, $parameter));

        return $builder;
    }
}
