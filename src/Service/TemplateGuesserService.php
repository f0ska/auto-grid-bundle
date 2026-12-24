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
use F0ska\AutoGridBundle\Model\FieldParameter;
use F0ska\AutoGridBundle\ValueObject\TemplateArea;
use F0ska\AutoGridBundle\View\BinaryViewService;
use F0ska\AutoGridBundle\View\ChoiceViewService;
use F0ska\AutoGridBundle\View\DefaultViewService;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

class TemplateGuesserService
{
    private array $templateByFormType = [
        CheckboxType::class => 'boolean',
        EntityType::class   => 'debug',
    ];
    private array $templateByDbalType = [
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

    public function guess(FieldParameter $field, EntityDefinition $definition): void
    {
        $this->guessViewService($field);

        $field->view['grid_truncate'] = $field->definition->truncate;
        $this->setFormat($field);
        $this->setFormExtra($field);

        $this->guessTemplate($field, $definition);
    }

    private function guessViewService(FieldParameter $field): void
    {
        $serviceId = $field->definition->viewService;

        if ($serviceId !== null) {
            $field->view['service'] = $serviceId;
            return;
        }

        if (isset($field->view['choices'])) {
            $field->view['service'] = ChoiceViewService::class;
            return;
        }

        if (in_array($field->definition->fieldMapping?->type, [Types::BINARY, Types::BLOB], true)) {
            $field->view['service'] = BinaryViewService::class;
            return;
        }

        $field->view['service'] = DefaultViewService::class;
    }

    private function guessTemplate(FieldParameter $field, EntityDefinition $definition): void
    {
        if (!empty($field->view['template'])) {
            return;
        }

        $template = $field->definition->viewTemplate;

        if ($template) {
            $field->view['template'] = $template;
            return;
        }

        if (isset($definition->templates[TemplateArea::GRID_COLUMN_VALUE])) {
            $field->view['template'] = $definition->templates[TemplateArea::GRID_COLUMN_VALUE];
            return;
        }

        if (isset($field->view['choices'])) {
            $field->view['template'] = $this->configuration->getFieldTemplate('choice');
            return;
        }

        $field->view['template'] = $this->getFieldTemplate($field);
    }

    private function setFormat(FieldParameter $field): void
    {
        $format = $field->definition->format;
        if ($format === null) {
            return;
        }
        if (empty($field->view['format'])) {
            $field->view['format'] = $format;
        }
        if (empty($field->view['template'])) {
            $field->view['template'] = $this->configuration->getFieldTemplate('date');
        }
    }

    private function getFieldTemplate(FieldParameter $field): string
    {
        $type = $field->definition->formType ?? '';
        $code = $this->templateByFormType[$type] ?? null;
        if ($code) {
            return $this->configuration->getFieldTemplate($code);
        }

        $dbalType = $field->definition->fieldMapping->type ?? '';
        $code = $this->templateByDbalType[$dbalType] ?? null;
        if ($code) {
            return $this->configuration->getFieldTemplate($code);
        }

        return $this->configuration->getFieldTemplate('text');
    }

    private function setFormExtra(FieldParameter $field): void
    {
        $prefix = $field->definition->valuePrefix;
        $suffix = $field->definition->valueSuffix;
        if (isset($field->view['money_pattern']) && str_contains($field->view['money_pattern'], '{{ widget }}')) {
            [$moneyPrefix, $moneySuffix] = explode('{{ widget }}', $field->view['money_pattern']);
            $prefix ??= $moneyPrefix;
            $suffix ??= $moneySuffix;
        }
        $field->view['value_prefix'] = $prefix;
        $field->view['value_suffix'] = $suffix;
    }
}
