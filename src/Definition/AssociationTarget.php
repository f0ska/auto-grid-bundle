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

namespace F0ska\AutoGridBundle\Definition;

use F0ska\AutoGridBundle\Attribute\Permission;

/**
 * Associated entity as far as a grid needs it.
 */
final readonly class AssociationTarget
{
    /**
     * @param class-string $entityClass
     * @param EntityIdentifier|null $identifier Null if the entity has a composite key or one with an SQL conversion.
     * @param mixed $label Value of the "choice_label" form option: property, callable or null for the string conversion.
     * @param list<string>|null $fields Names of fields that a query can compare; null if they are not known.
     * @param array<string, list<Permission>> $permissions Rules by field name, of fields that have rules.
     * @param bool $allowedByDefault Access to a field when no permission rule applies.
     */
    public function __construct(
        public string $entityClass,
        public ?EntityIdentifier $identifier,
        public mixed $label = null,
        public ?array $fields = null,
        public array $permissions = [],
        public bool $allowedByDefault = true
    ) {
    }
}
