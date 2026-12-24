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

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\Length;

use function Symfony\Component\String\u;

/**
 * @internal
 */
final class SearchFormBuilder
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly GridAccess $access,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    /**
     * Returns null if the search is not configured or not allowed.
     */
    public function buildSearchForm(GridContext $grid): ?FormInterface
    {
        $fields = $this->access->getSearchFields($grid);
        if ($fields === []) {
            return null;
        }
        $formName = 'search-' . $grid->id;
        $search = $grid->definition->search;
        $builder = $this->formFactory->createNamedBuilder(
            $formName,
            $grid->definition->formTypes['search'] ?? FormType::class,
            null,
            ['attr' => ['id' => $formName . uniqid('-'), 'data-turbo' => 'false']]
        );
        $builder->setMethod('POST');
        $builder->setAction($this->urlGenerator->generate($grid, 'search'));

        // A form type of the application may define the fields itself.
        if (!$builder->has('term')) {
            $builder->add('term', TextType::class, [
                'required' => false,
                'empty_data' => null,
                'attr' => ['minlength' => $search->minLength, 'maxlength' => $search->maxLength],
                'constraints' => [new Length(min: $search->minLength, max: $search->maxLength)],
            ]);
        }
        $builder->get('term')->setData($grid->state->get('search')['term'] ?? null);

        if ($search->fieldSelector) {
            if (!$builder->has('fields')) {
                $builder->add('fields', ChoiceType::class, [
                    'required' => false,
                    'multiple' => true,
                    'expanded' => true,
                    'choices' => $this->buildFieldChoices($grid, $fields),
                ]);
            }
            $builder->get('fields')->setData($grid->state->get('search')['fields'] ?? $fields);
        }

        return $builder->getForm();
    }

    /**
     * @param string[] $fields
     *
     * @return array<string, string>
     */
    private function buildFieldChoices(GridContext $grid, array $fields): array
    {
        $choices = [];
        foreach ($fields as $field) {
            $choices[$this->getFieldLabel($grid, $field)] = $field;
        }

        return $choices;
    }

    private function getFieldLabel(GridContext $grid, string $field): string
    {
        return $grid->definition->findField($field)->label ?? u($field)->replace('.', ' ')->snake()->replace('_', ' ')->title()->toString();
    }
}
