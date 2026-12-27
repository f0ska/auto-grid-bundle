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
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Search\DefaultSearch;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

/**
 * Finds the records that the user may choose for an association in search mode.
 *
 * The source is the query of all choices; in a filter, only those that a record in the scope of the grid references.
 *
 * @internal
 */
final class AssociationCandidates
{
    /** Greatest number of records in an answer. */
    public const int LIMIT = 20;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[AutowireLocator('autogrid.search_service', indexAttribute: 'key')]
        private readonly ContainerInterface $searchServices,
        private readonly GridQueryFactory $queries,
        private readonly RestrictionBuilder $restrictions
    ) {
    }

    /**
     * @return list<object> One record more than the limit if there are more.
     */
    public function search(
        GridContext $grid,
        FieldDefinition $field,
        QueryBuilder $source,
        bool $isFilter,
        string $term
    ): array {
        $builder = $this->createBuilder($grid, $field, $source, $isFilter);
        $search = $field->associationSearch;
        if ($term !== '') {
            /** @var SearchInterface $service */
            $service = $this->searchServices->get($search->service ?? DefaultSearch::class);
            $this->restrictions->apply($builder, [[
                static function (RecordQueryBuilder $part) use ($service, $term, $search, $grid): string {
                    $service->apply($part, $term, [$search->field], $grid);

                    return '';
                },
            ]]);
        }

        // The order of the search precedes the one of the source.
        $builder->resetDQLPart('orderBy')->addPartOrders();
        foreach ($source->getDQLPart('orderBy') as $order) {
            $builder->addOrderBy($order);
        }
        if ($builder->getDQLPart('orderBy') === []) {
            $builder->orderBy($builder->resolvePath($search->field));
        }
        $builder->setMaxResults(self::LIMIT + 1);

        // A join of the source can multiply the records.
        return iterator_to_array(new Paginator($builder, $source->getDQLPart('join') !== []), false);
    }

    /**
     * @param string[] $ids String forms of identifiers; one without a candidate is left out.
     *
     * @return list<object>
     */
    public function find(
        GridContext $grid,
        FieldDefinition $field,
        QueryBuilder $source,
        bool $isFilter,
        array $ids
    ): array {
        $identifier = $field->target->identifier;
        $values = [];
        foreach ($ids as $id) {
            try {
                $values[] = $identifier->parse($id, $this->entityManager);
            } catch (InvalidGridParameterException) {
                // The text is no identifier.
            }
        }
        if ($values === []) {
            return [];
        }
        $builder = $this->createBuilder($grid, $field, $source, $isFilter);

        return $builder
            ->andWhere(sprintf(
                '%s.%s IN (%s)',
                $builder->getRootAliases()[0],
                $identifier->property,
                $identifier->bind($builder, $builder->createAlias(), $values)
            ))
            ->getQuery()
            ->getResult();
    }

    private function createBuilder(
        GridContext $grid,
        FieldDefinition $field,
        QueryBuilder $source,
        bool $isFilter
    ): RecordQueryBuilder {
        $scope = $this->queries->createScopeBuilder($grid);
        $builder = $scope->createCopy($source);
        if (!$isFilter || ($grid->scope->expression === null && $grid->scope->context === [])) {
            return $builder;
        }

        $identifier = $field->target->identifier;
        $path = $scope->resolvePath($field->name);
        $reference = $scope->resolveIdentifierPath($path);
        $scope->select($reference === $path || $identifier->target !== null ? "IDENTITY($reference)" : $reference);
        $this->restrictions->apply($builder, [[
            static function (RecordQueryBuilder $part) use ($scope, $identifier): string {
                $part->setParameters($scope->getParameters());

                return sprintf('%s.%s IN (%s)', $part->getRootAliases()[0], $identifier->property, $scope->getDQL());
            },
        ]]);

        return $builder;
    }
}
