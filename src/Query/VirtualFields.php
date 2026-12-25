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
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Exception\RenderException;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\PropertyAccess\Exception\ExceptionInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Loads fields whose values come from DQL subqueries.
 *
 * @internal
 */
final class VirtualFields
{
    public function __construct(private readonly PropertyAccessorInterface $propertyAccessor)
    {
    }

    /**
     * Selects the values of all fields; execute() writes them into the records.
     */
    public function select(RecordQueryBuilder $builder, GridContext $grid): void
    {
        foreach ($this->getFields($grid) as $field) {
            $builder->addSelect(sprintf('(%s) AS %s', $this->buildDql($builder, $field), $this->getAlias($field)));
        }
    }

    /**
     * Selects the value of one field only for the order of the query.
     */
    public function selectHidden(RecordQueryBuilder $builder, FieldDefinition $field): void
    {
        $builder->addSelect(sprintf('(%s) AS HIDDEN %s', $this->buildDql($builder, $field), $this->getAlias($field)));
    }

    /**
     * Returns the result alias of a field, null if no DQL subquery provides it.
     */
    public function findAlias(GridContext $grid, string $name): ?string
    {
        $field = $this->getFields($grid)[$name] ?? null;

        return $field === null ? null : $this->getAlias($field);
    }

    /**
     * @return list<object> Records with the selected values.
     */
    public function execute(RecordQueryBuilder $builder, GridContext $grid): array
    {
        $rows = $builder->getQuery()->getResult();
        $fields = $this->getFields($grid);
        if ($fields === []) {
            return $rows;
        }

        $pageManager = $builder->getMaxResults() === null ? null : $builder->getEntityManager();
        $entities = [];
        foreach ($rows as $row) {
            $entity = $row[0];
            foreach ($fields as $field) {
                $this->setValue($entity, $field, $row[$this->getAlias($field)], $pageManager);
            }
            $entities[] = $entity;
        }

        return $entities;
    }

    /**
     * @return array<string, FieldDefinition> By name.
     */
    private function getFields(GridContext $grid): array
    {
        return array_filter(
            $grid->fields,
            static fn(FieldDefinition $field): bool => $field->kind === FieldKind::Virtual && $field->dql !== null
        );
    }

    private function getAlias(FieldDefinition $field): string
    {
        return 'vdql_' . md5($field->entityClass . ':' . $field->name);
    }

    private function buildDql(RecordQueryBuilder $builder, FieldDefinition $field): string
    {
        $root = $builder->getRootAliases()[0];
        $owner = $field->parent === null
            ? $root
            : (string) strstr($builder->resolvePath($field->name), '.', true);

        return str_replace(['{this}', '{root}'], [$owner, $root], (string) $field->dql);
    }

    /**
     * @param EntityManagerInterface|null $pageManager Given for a page, which loads the associations of visible fields
     *     itself. Writing into another associated record would load it, record by record.
     */
    private function setValue(
        object $entity,
        FieldDefinition $field,
        mixed $value,
        ?EntityManagerInterface $pageManager
    ): void {
        try {
            $object = $field->parent === null ? $entity : $this->propertyAccessor->getValue($entity, $field->parent);
            if ($object !== null && !$pageManager?->isUninitializedObject($object)) {
                $this->propertyAccessor->setValue($object, $field->property, $value);
            }
        } catch (ExceptionInterface $exception) {
            throw new RenderException(
                sprintf('Unable to set property "%s" in class "%s"', $field->property, $entity::class),
                previous: $exception
            );
        }
    }
}
