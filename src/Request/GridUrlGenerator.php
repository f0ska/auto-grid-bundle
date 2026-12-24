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

namespace F0ska\AutoGridBundle\Request;

use F0ska\AutoGridBundle\Attribute\Entity\ActionRoute;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Grid\GridState;
use F0ska\AutoGridBundle\Service\ConfigurationService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Generates URLs of grid actions.
 */
final class GridUrlGenerator
{
    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly ConfigurationService $configuration,
        private readonly PayloadEncoder $encoder,
        private readonly StateNormalizer $normalizer
    ) {
    }

    /**
     * @param array<string, mixed> $parameters Changes of the present state; null removes a value.
     */
    public function generate(GridContext $grid, string $action, array $parameters = []): string
    {
        $state = $grid->state->with($this->normalizer->normalizeChanges($parameters, $grid));
        $route = $grid->definition->routes[$action] ?? null;
        if ($route !== null) {
            return $this->generateActionRoute($grid, $route, $state);
        }

        return $this->router->generate(
            $grid->route->name,
            array_merge(
                $grid->route->parameters,
                ['_fragment' => $grid->containerId],
                $this->buildQuery($grid->id, $action, $state)
            )
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildQuery(string $gridId, string $action, GridState $state): array
    {
        if ($this->configuration->isSingleParamRequest()) {
            return [
                $this->configuration->getSingleParamRequestCode() => $this->encoder
                    ->encode($gridId, $action, $state->values),
            ];
        }

        return [
            $this->configuration->getMultiParamRequestId() => $gridId,
            $this->configuration->getMultiParamRequestAction() => $action,
            $this->configuration->getMultiParamRequestParams() => $state->values,
        ];
    }

    private function generateActionRoute(GridContext $grid, ActionRoute $route, GridState $state): string
    {
        $parameters = $state->has('id') ? ['id' => $state->get('id')] : [];
        foreach ($route->parameters as $name) {
            $value = $grid->route->prefixParameters[$name] ?? $grid->route->parameters[$name] ?? null;
            if ($value !== null) {
                $parameters[$name] = $value;
            }
        }

        return $this->router->generate($grid->route->prefix . ($route->route ?? $route->action), $parameters);
    }
}
