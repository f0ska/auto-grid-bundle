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

use F0ska\AutoGridBundle\Definition\FieldDefinition;
use Symfony\Component\Form\FormView;

/**
 * How a page shows one field; the template of the value receives it as the variable "display".
 */
final readonly class FieldView
{
    /**
     * @param string $template Template of the value.
     * @param string $viewService Key of the view service that prepares the value.
     * @param bool $isInline Whether the value is shown in a cell of the grid and not on the page of a record.
     * @param int $truncate Greatest length of a text, 0 for the whole text.
     * @param string|null $format Date or interval format.
     * @param string|null $order Direction in which the grid is ordered by the field: "asc", "desc" or null.
     * @param FormView|null $filterForm Null if the user may not filter by the field.
     * @param bool $isFiltered Whether the filter of the field is active.
     */
    public function __construct(
        public FieldDefinition $field,
        public string $template,
        public string $viewService,
        public bool $isInline = false,
        public int $truncate = 0,
        public ?string $format = null,
        public ?string $prefix = null,
        public ?string $suffix = null,
        public bool $isSortable = false,
        public ?string $order = null,
        public ?FormView $filterForm = null,
        public bool $isFiltered = false
    ) {
    }
}
