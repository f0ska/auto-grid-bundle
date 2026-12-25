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

namespace F0ska\AutoGridBundle\View;

use F0ska\AutoGridBundle\Definition\FieldsetDefinition;
use Symfony\Component\Form\FormView;

/**
 * What a page of a grid shows; the templates receive it as the variable "view".
 */
final readonly class GridView
{
    /**
     * @param string $theme Directory of the theme, to extend one of its templates.
     * @param string[] $formThemes
     * @param bool $isEmbedded Whether the surrounding page has the title and the buttons that do not belong to a record.
     * @param array<string, FieldView> $fields Visible fields by name; empty on the page of a form.
     * @param FieldsetDefinition[] $fieldsets Fieldsets with their visible fields; empty if there are none.
     * @param list<string> $otherFields Names of the visible fields without a fieldset.
     * @param array<string, bool> $buttons Whether the page shows the button of an action, by action code; a button of a
     *     record also needs the access to that record.
     * @param int $columnCount Number of the columns of the grid.
     * @param bool $hasActionColumn Whether the grid has a column for buttons.
     * @param FormView|null $massForm Null, as every form, if it is not available.
     * @param string $advancedFilterDisplay "modal" or "inline".
     * @param bool $isAdvancedFilterOpen Whether the inline filter shows its fields before the user opens it.
     */
    public function __construct(
        public string $theme,
        public array $formThemes,
        public string $containerClass,
        public bool $isEmbedded,
        public array $fields = [],
        public array $fieldsets = [],
        public array $otherFields = [],
        public array $buttons = [],
        public ?FormView $deleteForm = null,
        public ?Pagination $pagination = null,
        public int $columnCount = 0,
        public bool $hasActionColumn = false,
        public ?FormView $massForm = null,
        public ?FormView $exportForm = null,
        public ?FormView $searchForm = null,
        public ?FormView $advancedFilterForm = null,
        public string $advancedFilterDisplay = 'modal',
        public bool $isAdvancedFilterOpen = false
    ) {
    }
}
