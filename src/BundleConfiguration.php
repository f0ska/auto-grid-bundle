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

namespace F0ska\AutoGridBundle;

/**
 * Reads the configuration of the bundle.
 *
 * @internal
 */
final class BundleConfiguration
{
    public function __construct(private readonly array $config)
    {
    }

    /**
     * @param string $area Key below "template" in the configuration, such as "action.grid".
     *
     * @return string|null Path as configured, null if the configuration has no template for the area.
     */
    public function getTemplate(string $area): ?string
    {
        $template = $this->config['template'];
        foreach (explode('.', $area) as $node) {
            $template = $template[$node] ?? null;
        }

        return is_string($template) ? $template : null;
    }

    public function getFieldFormat(string $type): string
    {
        return $this->config['view']['field_formats'][$type];
    }

    public function getPaginationLimits(): array
    {
        return $this->config['grid']['pagination_limits'];
    }

    public function getGridTextTruncate(): int
    {
        return $this->config['grid']['truncate_text'];
    }

    public function canStoreNavigationInSession(): bool
    {
        return $this->config['session']['store_navigation'];
    }

    public function getFriendlyId(): string
    {
        return $this->config['view']['friendly_id'];
    }

    public function isSingleParamRequest(): bool
    {
        return $this->config['request']['single_parameter_mode'];
    }

    public function getSingleParamRequestCode(): string
    {
        return $this->config['request']['single_parameter_code'];
    }

    public function getMultiParamRequestId(): string
    {
        return $this->config['request']['parameter_codes']['id'];
    }

    public function getMultiParamRequestAction(): string
    {
        return $this->config['request']['parameter_codes']['action'];
    }

    public function getMultiParamRequestParams(): string
    {
        return $this->config['request']['parameter_codes']['params'];
    }

    public function getTheme(): string
    {
        return $this->config['template']['theme'];
    }

    /**
     * @return string[]
     */
    public function getFormThemes(): array
    {
        return $this->config['template']['form_themes'];
    }

    public function getDefaultButtonsPositions(): array
    {
        return $this->config['buttons'];
    }

    public function formBooleanAsSelect(): bool
    {
        return $this->config['form']['default_boolean_as_select'];
    }

    public function showEntityTitle(): bool
    {
        return $this->config['view']['show_entity_title'];
    }

    public function formDateAsRange(): bool
    {
        return $this->config['form']['default_date_filter_range'];
    }

    public function getRelationLabelCandidates(): array
    {
        return $this->config['form']['relation_label_candidates'];
    }
}
