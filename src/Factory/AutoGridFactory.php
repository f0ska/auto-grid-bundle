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

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Parameter;
use F0ska\AutoGridBundle\Exception\InvalidGridIdException;
use F0ska\AutoGridBundle\Exception\RequestException;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Grid\GridMode;
use F0ska\AutoGridBundle\Grid\GridRoute;
use F0ska\AutoGridBundle\Grid\GridScope;
use F0ska\AutoGridBundle\Metadata\DefinitionProvider;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Creates grids and runs their actions.
 */
final class AutoGridFactory
{
    public function __construct(
        private readonly DefinitionProvider $definitionProvider,
        private readonly GridIdGenerator $gridIdGenerator,
        private readonly GridLifecycle $lifecycle,
        private readonly RequestStack $requestStack
    ) {
    }

    /**
     * @param class-string $entityClass
     * @param string|null $gridId ASCII letters, digits, "_" and "-"; generated if null.
     * @param Expr\Comparison|Expr\Func|Expr\Andx|Expr\Orx|string|null $queryExpression
     * @param ArrayCollection<int, Parameter>|null $queryParameters
     * @param string|null $initialAction
     * @param array<string, int|string|array> $initialParameters
     * @param string|null $routePrefix
     * @param array<string, int|string> $routeParameters
     * @param array<array-key, mixed> $customization
     * @param GridMode $mode
     * @param array<string, mixed> $context
     */
    public function create(
        string $entityClass,
        ?string $gridId = null,
        Expr\Comparison|Expr\Func|Expr\Andx|Expr\Orx|string|null $queryExpression = null,
        ?ArrayCollection $queryParameters = null,
        ?string $initialAction = null,
        array $initialParameters = [],
        ?string $routePrefix = null,
        array $routeParameters = [],
        array $customization = [],
        GridMode $mode = GridMode::Default,
        array $context = []
    ): AutoGrid {
        if ($gridId !== null) {
            InvalidGridIdException::check($gridId);
        }
        $request = $this->requestStack->getCurrentRequest() ?? throw new RequestException('Request not found');
        $definition = $this->definitionProvider->get($entityClass);

        return $this->lifecycle->run(
            new GridContext(
                id: $gridId ?? $this->gridIdGenerator->generateGridId($definition->entityClass),
                action: $initialAction ?: 'grid',
                definition: $definition,
                containerId: $this->gridIdGenerator->generateContainerId(),
                scope: new GridScope($queryExpression ?: null, $queryParameters ?? [], $context),
                route: new GridRoute(
                    (string) $request->attributes->get('_route'),
                    $request->attributes->get('_route_params') ?? [],
                    $routePrefix,
                    $routeParameters
                ),
                mode: $mode,
                customization: $customization,
                initialParameters: $initialParameters
            ),
            $request
        );
    }
}
