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

namespace F0ska\AutoGridBundle\Model;

use F0ska\AutoGridBundle\Definition\FieldsetDefinition;
use Symfony\Component\Form\FormView;

/**
 * Data that the templates of one action display.
 *
 * @internal
 */
final class ViewParameter
{
    public string $containerClass = '';

    /** @var array<string, bool> Visible parts of the page around the grid. */
    public array $chrome = [];

    /** @var array<string, array<string, mixed>> Display data by field name. */
    public array $fields = [];

    /** @var array{page: int, count: int, limit: int, limits: list<int>} */
    public array $pagination = [
        'page' => 1,
        'count' => 0,
        'limit' => 1,
        'limits' => [1],
    ];

    /** @var array<string, FormView> By field name. */
    public array $filterFormViews = [];

    public ?FormView $advancedFilterFormView = null;
    public ?FormView $searchFormView = null;
    public ?FormView $massActionFormView = null;

    /** @var array<string, string> Codes by label. */
    public array $massActionChoices = [];

    public ?FormView $exportActionFormView = null;
    public ?FormView $deleteActionFormView = null;

    /** @var array<string, string> Codes by label. */
    public array $exportActionChoices = [];

    /** @var array{defined: array<string, FieldsetDefinition>, not_defined: list<string>} */
    public array $fieldset = ['defined' => [], 'not_defined' => []];

    /** @var string[] */
    public array $formThemes = [];
}
