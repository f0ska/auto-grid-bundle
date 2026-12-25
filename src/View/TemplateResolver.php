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

use F0ska\AutoGridBundle\BundleConfiguration;
use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Decides which template renders an area of a grid.
 *
 * @internal
 */
final class TemplateResolver
{
    public function __construct(
        private readonly BundleConfiguration $configuration,
        private readonly RequestStack $requestStack
    ) {
    }

    /**
     * @param string $area Constant of TemplateArea.
     */
    public function get(string $area, ?EntityDefinition $definition = null): string
    {
        return $this->find($area, $definition)
            ?? throw new InvalidArgumentException(sprintf('Unknown template area "%s".', $area));
    }

    /**
     * Returns null if neither the entity nor the configuration has a template for the area.
     */
    public function find(string $area, ?EntityDefinition $definition = null): ?string
    {
        if (isset($definition->templates[$area])) {
            return $definition->templates[$area];
        }
        $template = $this->configuration->getTemplate($area);

        return $template === null || str_starts_with($template, '@')
            ? $template
            : sprintf('%s/%s', $this->getTheme(), $template);
    }

    public function getTheme(): string
    {
        return $this->readRouteValue('_autogrid_theme') ?? $this->configuration->getTheme();
    }

    /**
     * @return string[] A block of a later theme replaces the same block of an earlier one.
     */
    public function getFormThemes(EntityDefinition $definition): array
    {
        $themes = $definition->formThemes
            ?? $this->readRouteValue('_autogrid_form_themes')
            ?? $this->configuration->getFormThemes();
        $hasSearch = array_any(
            $definition->fields,
            static fn(FieldDefinition $field): bool => $field->associationSearch !== null
        );

        return $hasSearch ? [$this->get(TemplateArea::FORM_ASSOCIATION_SEARCH, $definition), ...$themes] : $themes;
    }

    private function readRouteValue(string $name): mixed
    {
        return $this->requestStack->getCurrentRequest()?->attributes->get($name);
    }
}
