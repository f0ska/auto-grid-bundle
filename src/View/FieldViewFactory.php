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

use Doctrine\DBAL\Types\Types;
use F0ska\AutoGridBundle\DBAL\TypesCompatibility;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

/**
 * Decides how a field is displayed.
 *
 * @internal
 */
final class FieldViewFactory
{
    private const array TEMPLATE_BY_DBAL_TYPE = [
        Types::SIMPLE_ARRAY              => 'simple_array',
        Types::JSON                      => 'json',
        TypesCompatibility::TYPES_ARRAY  => 'json',
        TypesCompatibility::TYPES_OBJECT => 'json',
        Types::ASCII_STRING              => 'ascii_string',
        Types::BINARY                    => 'binary',
        Types::BLOB                      => 'binary',
    ];

    public function __construct(
        private readonly TemplateResolver $templates,
        private readonly FieldFormReader $fieldForms
    ) {
    }

    /**
     * @param mixed ...$column Values of FieldView that only a column of the grid has.
     */
    public function create(FieldDefinition $field, GridContext $grid, mixed ...$column): FieldView
    {
        $type = $field->fieldMapping?->type;
        $hasChoices = $field->kind === FieldKind::Association || $this->fieldForms->hasChoices($field);
        [$prefix, $suffix] = $this->fieldForms->getMoneyTexts($field);
        $isInline = $grid->action === 'grid';

        return new FieldView(...$column + [
            'field' => $field,
            'template' => $field->viewTemplate ?? $this->templates->get('field.' . match (true) {
                $field->format !== null => 'date',
                $hasChoices => 'choice',
                $field->formType === CheckboxType::class => 'boolean',
                default => self::TEMPLATE_BY_DBAL_TYPE[$type ?? ''] ?? 'text',
            }, $grid->definition),
            'viewService' => $field->viewService ?? match (true) {
                $hasChoices => ChoiceViewService::class,
                in_array($type, [Types::BINARY, Types::BLOB], true) => BinaryViewService::class,
                default => DefaultViewService::class,
            },
            'isInline' => $isInline,
            'truncate' => $isInline ? $field->truncate : 0,
            'format' => $field->format,
            'prefix' => $field->valuePrefix ?? ($prefix === '' ? null : $prefix),
            'suffix' => $field->valueSuffix ?? ($suffix === '' ? null : $suffix),
        ]);
    }
}
