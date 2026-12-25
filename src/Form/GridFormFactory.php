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

namespace F0ska\AutoGridBundle\Form;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Grid\GridState;
use F0ska\AutoGridBundle\Query\AssociationCandidates;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormRegistryInterface;

/**
 * Starts the forms that a page submits to an action of its grid, and adds the fields of the grid to them.
 *
 * @internal
 */
final class GridFormFactory
{
    /** Contains "_", which the documented alias of a grid query never does. */
    private const string SOURCE_ALIAS = 'autogrid_choice';

    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly FormRegistryInterface $formRegistry,
        private readonly GridUrlGenerator $urlGenerator,
        private readonly AssociationCandidates $candidates,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public static function getName(GridContext $grid, string $prefix): string
    {
        return $prefix . '-' . $grid->id;
    }

    /**
     * @param string $prefix Start of the form name, which ends with the grid id.
     * @param object|null $entity Record that the form edits; its form has a predictable HTML id.
     */
    public function createBuilder(
        GridContext $grid,
        string $action,
        string $prefix,
        ?object $entity = null
    ): FormBuilderInterface {
        $name = self::getName($grid, $prefix);
        // The search is the only form that the application does not define.
        $type = $action === 'search' ? null : $grid->definition->formTypes[$action] ?? null;

        return $this->formFactory
            ->createNamedBuilder($name, $type ?? FormType::class, $entity, ['attr' => [
                'id' => $entity === null ? $name . uniqid('-') : $name,
                'data-turbo' => 'false',
            ]])
            ->setMethod('POST')
            ->setAction($this->urlGenerator->generate($grid, $action));
    }

    /**
     * Starts a form that is never submitted and only provides the choices of one field.
     */
    public function createFieldBuilder(): FormBuilderInterface
    {
        return $this->formFactory->createNamedBuilder('field');
    }

    /**
     * Adds a field of the grid to a form.
     *
     * @param string $action Code of the action that receives the form.
     * @param class-string|null $type
     * @param array<string, mixed> $options
     * @param string|null $term Term of an answer of the association search, null for the form of a page.
     */
    public function addField(
        FormBuilderInterface $builder,
        GridContext $grid,
        FieldDefinition $field,
        string $action,
        ?string $type,
        array $options,
        ?string $term = null
    ): void {
        if ($field->associationSearch !== null) {
            $options = $this->buildSearchOptions($grid, $field, $action, (string) $type, $options, $term) + $options;
        }
        $builder->add($field->name, $type, $options + ['label' => $field->label]);
    }

    /**
     * Replaces the full list of an EntityType: a page has only the selected records, an answer only the matching ones.
     *
     * @param class-string $type
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function buildSearchOptions(
        GridContext $grid,
        FieldDefinition $field,
        string $action,
        string $type,
        array $options,
        ?string $term
    ): array {
        $resolver = $this->formRegistry->getType($type)->getOptionsResolver();
        if (!$resolver->isDefined('query_builder')) {
            $this->fail($field, sprintf('needs a form type based on EntityType, "%s" given', $type));
        }
        // The type may have defaults of its own.
        $resolved = $resolver->resolve($options);
        if (isset($options['choice_loader']) || $resolved['choices'] !== null || $resolved['expanded']) {
            $this->fail($field, 'does not support the form options "choices", "choice_loader" and "expanded"');
        }
        /** @var QueryBuilder $source */
        $source = $resolved['query_builder']
            ?? $resolved['em']->getRepository($resolved['class'])->createQueryBuilder(self::SOURCE_ALIAS);
        if ($source->getMaxResults() !== null || $source->getFirstResult() > 0) {
            $this->fail($field, 'needs a "query_builder" without a limit or offset');
        }

        $isFilter = in_array($action, ['filter', 'advanced_filter'], true);
        $identifier = $field->target?->identifier;

        return [
            'choice_lazy' => $term === null,
            'choice_loader' => new AssociationChoiceLoader(
                fn(): array => $this->candidates->search($grid, $field, $source, $isFilter, (string) $term),
                fn(array $values): array => $this->candidates->find($grid, $field, $source, $isFilter, $values)
            ),
            'choice_value' => fn(?object $record): string => $record === null
                ? ''
                : $identifier->toString($record, $this->entityManager),
            'group_by' => null,
            'preferred_choices' => [],
            'block_prefix' => 'autogrid_association_search',
            'attr' => [
                'data-url' => $this->urlGenerator->generate($grid->with(state: new GridState()), 'association_search'),
                'data-form' => $action,
                'data-field' => $field->name,
            ] + ($options['attr'] ?? []),
        ];
    }

    private function fail(FieldDefinition $field, string $reason): never
    {
        throw new InvalidDefinitionException($field->entityClass, $field->name, 'AssociationSearch ' . $reason . '.');
    }
}
