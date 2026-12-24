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
use F0ska\AutoGridBundle\Definition\SelectableAction;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;

/**
 * @internal
 */
final class ChoiceBuilder
{
    public function __construct(private readonly GridAccess $access)
    {
    }

    /**
     * @return array<string, string>
     */
    public function buildMassChoices(GridContext $grid): array
    {
        return $this->buildActionChoices($grid->definition->massActions);
    }

    /**
     * @return array<string, string>
     */
    public function buildExportChoices(GridContext $grid): array
    {
        return $this->buildActionChoices($grid->definition->exportActions);
    }

    /**
     * @param array<string, SelectableAction> $actions
     *
     * @return array<string, string>
     */
    private function buildActionChoices(array $actions): array
    {
        $choices = [];
        foreach ($actions as $action) {
            if ($this->access->isSelectable($action)) {
                $choices[$action->name] = $action->code;
            }
        }

        return $choices;
    }

    /**
     * @param array<string|int, ChoiceView> $choices
     * @return array<string, string>
     */
    public function buildChoicesFromChoices(array $choices): array
    {
        $result = [];
        foreach ($choices as $choice) {
            if (is_string($choice->label)) {
                $result[$choice->label] = $choice->value;
            }
        }
        return $result;
    }
}
