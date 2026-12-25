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

namespace F0ska\AutoGridBundle\Factory;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Definition\FilterDefinition;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Metadata\FormGuesser;
use F0ska\AutoGridBundle\Query\Filter\AssociationCondition;
use F0ska\AutoGridBundle\Query\Filter\ExactCondition;
use F0ska\AutoGridBundle\Query\Filter\InCondition;
use F0ska\AutoGridBundle\Query\Filter\RangeCondition;
use F0ska\AutoGridBundle\Request\StateNormalizer;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;

/**
 * Checks that the fields named in the state of a grid support their use and that the user may use them.
 *
 * @internal
 */
final class StateValidator
{
    /** Conditions that compare a field with whole values. */
    private const array COMPARISONS = [
        AssociationCondition::class,
        ExactCondition::class,
        InCondition::class,
        RangeCondition::class,
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GridAccess $access,
        private readonly StateNormalizer $normalizer,
        private readonly FormGuesser $formGuesser
    ) {
    }

    /**
     * @throws InvalidGridParameterException
     */
    public function validate(GridContext $grid): void
    {
        $this->validateFilter($grid);
        $this->validateOrder($grid);
        $this->validateSearch($grid);
    }

    private function validateFilter(GridContext $grid): void
    {
        foreach ($grid->state->get('filter', []) as $name => $value) {
            $field = $grid->fields[$name] ?? $this->fail('unknown filter field "%s"', (string) $name);
            if (
                $field->filter === null
                || (!$this->access->isFilterable($grid, $field) && !$this->isInitial($grid, 'filter', $name, $value))
            ) {
                $this->fail('field "%s" is not filterable', $name);
            }
            if (is_array($value) && !$this->acceptsList($field->filter)) {
                $this->fail('invalid filter value for field "%s"', $name);
            }
            $identifier = $grid->definition->findIdentifier($field);
            if ($identifier !== null && in_array($field->filter->condition, self::COMPARISONS, true)) {
                foreach ((array) $value as $text) {
                    // A range may leave out one of its limits.
                    if ($text !== '' || $field->filter->condition !== RangeCondition::class) {
                        $identifier->parse($text, $this->entityManager);
                    }
                }
            }
        }
    }

    private function validateOrder(GridContext $grid): void
    {
        foreach ($grid->state->get('order', []) as $name => $direction) {
            $field = $grid->fields[$name] ?? $this->fail('unknown order field "%s"', $name);
            if (
                !$field->canBeOrdered()
                || (!$this->access->isSortable($grid, $field) && !$this->isInitial($grid, 'order', $name, $direction))
            ) {
                $this->fail('field "%s" is not sortable', $name);
            }
        }
    }

    private function validateSearch(GridContext $grid): void
    {
        $value = $grid->state->get('search');
        if ($value === null) {
            return;
        }

        $search = $grid->definition->search;
        $allowedFields = $this->access->getSearchFields($grid);
        if ($search === null || $allowedFields === []) {
            $this->fail('search is not enabled or not allowed');
        }
        $length = mb_strlen($value['term'], 'UTF-8');
        if ($length < $search->minLength || $length > $search->maxLength) {
            $this->fail('search term length is outside allowed bounds');
        }
        $fields = $value['fields'] ?? [];
        if ($fields !== [] && !$search->fieldSelector) {
            $this->fail('search fields selector is not enabled');
        }
        foreach (array_diff($fields, $allowedFields) as $field) {
            $this->fail('unknown search field "%s"', $field);
        }
    }

    /**
     * Whether the controller itself set the value, for which the access of the user does not matter.
     */
    private function isInitial(GridContext $grid, string $parameter, string $field, mixed $value): bool
    {
        $initial = $grid->initialParameters[$parameter] ?? null;

        return $initial !== null
            && ($this->normalizer->normalize($parameter, $initial, $grid)[$field] ?? null) === $value;
    }

    private function acceptsList(FilterDefinition $filter): bool
    {
        return in_array($filter->condition, [RangeCondition::class, InCondition::class], true)
            || !empty($filter->formOptions['multiple'])
            || $this->formGuesser->isFormType($filter->formType, CollectionType::class);
    }

    private function fail(string $reason, string ...$arguments): never
    {
        throw new InvalidGridParameterException('Invalid request parameter: ' . sprintf($reason, ...$arguments));
    }
}
