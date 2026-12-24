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

use Doctrine\DBAL\Types\Types;
use F0ska\AutoGridBundle\DBAL\TypesCompatibility;
use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\ValueObject\TemplateArea;
use F0ska\AutoGridBundle\View\BinaryViewService;
use F0ska\AutoGridBundle\View\ChoiceViewService;
use F0ska\AutoGridBundle\View\DefaultViewService;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

/**
 * @internal
 */
final class TemplateGuesserService
{
    private const array TEMPLATE_BY_FORM_TYPE = [
        CheckboxType::class => 'boolean',
        EntityType::class   => 'debug',
    ];

    private const array TEMPLATE_BY_DBAL_TYPE = [
        Types::SIMPLE_ARRAY              => 'simple_array',
        Types::JSON                      => 'json',
        TypesCompatibility::TYPES_ARRAY  => 'json',
        TypesCompatibility::TYPES_OBJECT => 'json',
        Types::ASCII_STRING              => 'ascii_string',
        Types::BINARY                    => 'binary',
        Types::BLOB                      => 'binary',
    ];

    public function __construct(private readonly ConfigurationService $configuration)
    {
    }

    /**
     * @param array<string, mixed> $formVariables Choices and money pattern of the form field, if it has them.
     *
     * @return array<string, mixed>
     */
    public function guess(FieldDefinition $field, EntityDefinition $definition, array $formVariables): array
    {
        $prefix = $field->valuePrefix;
        $suffix = $field->valueSuffix;
        if (str_contains($formVariables['money_pattern'] ?? '', '{{ widget }}')) {
            [$moneyPrefix, $moneySuffix] = explode('{{ widget }}', $formVariables['money_pattern']);
            $prefix ??= $moneyPrefix;
            $suffix ??= $moneySuffix;
        }

        return $formVariables + [
            'service' => $this->guessViewService($field, isset($formVariables['choices'])),
            'template' => $this->guessTemplate($field, $definition, isset($formVariables['choices'])),
            'format' => $field->format,
            'grid_truncate' => $field->truncate,
            'value_prefix' => $prefix,
            'value_suffix' => $suffix,
        ];
    }

    private function guessViewService(FieldDefinition $field, bool $hasChoices): string
    {
        if ($field->viewService !== null) {
            return $field->viewService;
        }
        if ($hasChoices) {
            return ChoiceViewService::class;
        }

        return in_array($field->fieldMapping?->type, [Types::BINARY, Types::BLOB], true)
            ? BinaryViewService::class
            : DefaultViewService::class;
    }

    private function guessTemplate(FieldDefinition $field, EntityDefinition $definition, bool $hasChoices): string
    {
        return match (true) {
            $field->format !== null => $this->configuration->getFieldTemplate('date'),
            (bool) $field->viewTemplate => $field->viewTemplate,
            isset($definition->templates[TemplateArea::GRID_COLUMN_VALUE])
                => $definition->templates[TemplateArea::GRID_COLUMN_VALUE],
            $hasChoices => $this->configuration->getFieldTemplate('choice'),
            default => $this->configuration->getFieldTemplate(
                self::TEMPLATE_BY_FORM_TYPE[$field->formType ?? '']
                    ?? self::TEMPLATE_BY_DBAL_TYPE[$field->fieldMapping->type ?? '']
                    ?? 'text'
            ),
        };
    }
}
