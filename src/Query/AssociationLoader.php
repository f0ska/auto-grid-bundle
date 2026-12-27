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
use Doctrine\ORM\Mapping\ClassMetadata;
use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Loads the associations that a page shows, with a number of queries that does not depend on the number of records.
 *
 * @internal
 */
final class AssociationLoader
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GridAccess $access
    ) {
    }

    /**
     * Loads to-one associations in the query of the records.
     *
     * The database would join them also to every record that a page skips. The query of a page therefore loads only those
     * that it joins anyway and those that Doctrine would otherwise load record by record; load() does the rest.
     */
    public function join(RecordQueryBuilder $builder, GridContext $grid): void
    {
        $metadata = $this->entityManager->getClassMetadata($grid->definition->entityClass);
        $isPage = $builder->getMaxResults() !== null;
        foreach ($this->getVisibleNames($grid) as $name) {
            if (
                $metadata->isSingleValuedAssociation($name)
                && (!$isPage || $builder->isJoined($name) || !$this->isLazy($metadata, $name))
            ) {
                $builder->fetchAssociation($name);
            }
        }
    }

    /**
     * Loads the associations that the query of a page did not load, each by one query.
     *
     * @param list<object> $records
     */
    public function load(array $records, RecordQueryBuilder $page, GridContext $grid): void
    {
        $identifier = $grid->definition->identifier;
        $ids = array_map(fn(object $record): mixed => $identifier->read($record, $this->entityManager), $records);
        foreach ($ids === [] ? [] : $this->getVisibleNames($grid) as $name) {
            if ($page->isJoined($name)) {
                continue;
            }
            $builder = $this->entityManager->createQueryBuilder()
                ->select('record', 'associated')
                ->from($grid->definition->entityClass, 'record')
                ->leftJoin('record.' . $name, 'associated');
            // Doctrine completes the records that it manages already.
            $builder
                ->where(sprintf('record.%s IN (%s)', $identifier->property, $identifier->bind($builder, 'ids', $ids)))
                ->getQuery()
                ->getResult();
        }
    }

    /**
     * @return list<string> Names of the associations whose record or a field of it is visible.
     */
    private function getVisibleNames(GridContext $grid): array
    {
        $names = [];
        foreach ($grid->fields as $field) {
            $name = $field->kind === FieldKind::Association ? $field->name : $field->parent;
            if ($name !== null && $this->access->isFieldGranted($grid, $field, $grid->action)) {
                $names[$name] = $name;
            }
        }

        return array_values($names);
    }

    /**
     * Doctrine has no lazy object for the inverse side of a to-one association and for a target with subclasses.
     */
    private function isLazy(ClassMetadata $metadata, string $name): bool
    {
        $target = $this->entityManager->getClassMetadata($metadata->getAssociationTargetClass($name));

        return !$metadata->isAssociationInverseSide($name) && $target->subClasses === [];
    }
}
