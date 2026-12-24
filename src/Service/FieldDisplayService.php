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

namespace F0ska\AutoGridBundle\Service;

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Builder\EntityFormBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\FormView;
use WeakMap;

/**
 * Describes how the fields of a grid are displayed, once for every context.
 *
 * @internal
 */
final class FieldDisplayService
{
    /** @var WeakMap<GridContext, array<string, array<string, mixed>>> */
    private WeakMap $displays;

    public function __construct(
        private readonly EntityFormBuilder $entityFormBuilder,
        private readonly TemplateGuesserService $templateGuesser,
        private readonly GridAccess $access
    ) {
        $this->displays = new WeakMap();
    }

    /**
     * @return array<string, array<string, mixed>> By field name.
     */
    public function get(GridContext $grid): array
    {
        return $this->displays[$grid] ??= $this->build($grid);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function build(GridContext $grid): array
    {
        $formView = $this->entityFormBuilder->buildDisplayForm($grid)->createView();
        $display = [];
        foreach ($grid->fields as $name => $field) {
            $display[$name] = $this->templateGuesser->guess(
                $field,
                $grid->definition,
                $this->readFormVariables($formView, $name)
            ) + [
                'can_sort' => $this->access->isSortable($grid, $field),
                'can_filter' => $this->access->isFilterable($grid, $field),
                'permissions' => [
                    'grid' => $this->access->isFieldGranted($grid, $field, 'grid'),
                    'view' => $this->access->isFieldGranted($grid, $field, 'view'),
                ],
            ];
        }

        return $display;
    }

    /**
     * @return array<string, mixed>
     */
    private function readFormVariables(FormView $formView, string $name): array
    {
        $variables = $formView->children[$name]->vars ?? [];

        return array_filter([
            'choices' => $variables['choices'] ?? null,
            'money_pattern' => $variables['money_pattern'] ?? null,
        ]);
    }
}
