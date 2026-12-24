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

namespace F0ska\AutoGridBundle\Factory;

use F0ska\AutoGridBundle\Exception\RequestException;
use F0ska\AutoGridBundle\Service\ConfigurationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Numbers the grids of a request, so that ids are the same whenever the page is requested.
 *
 * @internal
 */
final class GridIdGenerator
{
    private const string ORDINALS_ATTRIBUTE = '_f0ska_autogrid_ordinals';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ConfigurationService $configuration
    ) {
    }

    /**
     * @param class-string $entityClass
     */
    public function generateGridId(string $entityClass): string
    {
        $route = $this->requestStack->getCurrentRequest()?->attributes->get('_route');

        return hash('xxh128', sprintf('%s_%s_%d', $route, $entityClass, $this->next($entityClass)));
    }

    /**
     * Generates the id of the HTML element that contains the grid.
     */
    public function generateContainerId(): string
    {
        $ordinal = $this->next('');

        return $this->configuration->getFriendlyId() . ($ordinal > 1 ? $ordinal : '');
    }

    private function next(string $key): int
    {
        $attributes = $this->getMainRequest()->attributes;
        $ordinals = $attributes->get(self::ORDINALS_ATTRIBUTE, []);
        $ordinals[$key] = ($ordinals[$key] ?? 0) + 1;
        $attributes->set(self::ORDINALS_ATTRIBUTE, $ordinals);

        return $ordinals[$key];
    }

    private function getMainRequest(): Request
    {
        return $this->requestStack->getMainRequest() ?? throw new RequestException('Request not found');
    }
}
