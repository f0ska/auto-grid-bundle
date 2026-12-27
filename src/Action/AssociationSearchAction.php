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

namespace F0ska\AutoGridBundle\Action;

use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Form\EntityFormBuilder;
use F0ska\AutoGridBundle\Form\FilterFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\AssociationCandidates;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Answers the search field of an association with the matching choices.
 *
 * @internal
 */
final class AssociationSearchAction extends AbstractAction
{
    public function __construct(
        private readonly FilterFormBuilder $filterForms,
        private readonly EntityFormBuilder $entityForms,
        private readonly RequestStack $requestStack,
        private readonly TranslatorInterface $translator
    ) {
    }

    /**
     * The access to the form and to its field decides.
     */
    public function isRestrictable(): bool
    {
        return false;
    }

    public function execute(GridContext $grid): JsonResponse
    {
        $action = $this->read('agForm');
        $field = $grid->fields[$this->read('agField')] ?? null;
        $term = trim($this->read('agTerm'));
        $form = $field?->associationSearch === null ? null : match ($action) {
            'filter', 'advanced_filter' => $this->filterForms->buildSearchForm($grid, $field, $action, $term),
            'create', 'edit' => $this->entityForms->buildSearchForm($grid->with(action: $action), $field, $term),
            default => null,
        };
        if ($form === null) {
            throw new GridAccessDeniedException();
        }

        $view = $form->createView()[$field->name];
        $results = array_map(
            fn(ChoiceView $choice): array => [
                'value' => $choice->value,
                'label' => $this->translate($choice, $view->vars['choice_translation_domain']),
            ],
            array_values($view->vars['choices'])
        );

        return new JsonResponse([
            'results' => array_slice($results, 0, AssociationCandidates::LIMIT),
            'hasMore' => count($results) > AssociationCandidates::LIMIT,
        ]);
    }

    private function read(string $name): string
    {
        $value = $this->requestStack->getCurrentRequest()?->query->all()[$name] ?? '';

        return is_string($value) && mb_check_encoding($value, 'UTF-8')
            ? $value
            : throw new InvalidGridParameterException('Bad request');
    }

    /**
     * Translates a label as the form themes of Symfony do.
     */
    private function translate(ChoiceView $choice, string|false|null $domain): string
    {
        return match (true) {
            $domain === false => (string) $choice->label,
            $choice->label instanceof TranslatableInterface => $choice->label->trans($this->translator),
            default => $this->translator->trans((string) $choice->label, $choice->labelTranslationParameters, $domain),
        };
    }
}
