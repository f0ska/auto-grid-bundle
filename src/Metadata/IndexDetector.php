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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * Finds out from the mapping whether the database has an index for a field.
 *
 * @internal
 */
final class IndexDetector
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function hasIndex(ClassMetadata $metadata, string $field): bool
    {
        if ($metadata->isIdentifier($field) || $metadata->isUniqueField($field) || $metadata->isIndexed($field)) {
            return true;
        }

        $column = $metadata->getColumnName($field);
        foreach ($this->getIndexes($metadata, $field) as $index) {
            if (in_array($field, $index['fields'] ?? [], true)) {
                return true;
            }
            foreach ($index['columns'] ?? [] as $indexColumn) {
                if (trim($indexColumn, '`') === $column) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return iterable<array{fields?: string[], columns?: string[]}>
     */
    private function getIndexes(ClassMetadata $metadata, string $field): iterable
    {
        // In a joined hierarchy the column belongs to the table of the class that declares it.
        $owner = $metadata->getFieldMapping($field)->inherited;
        $table = ($owner === null ? $metadata : $this->entityManager->getClassMetadata($owner))->table;

        yield from array_values($table['indexes'] ?? []);
        yield from array_values($table['uniqueConstraints'] ?? []);
    }
}
