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
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\Query\Expr\Func;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\Query\Parameter;
use F0ska\AutoGridBundle\Exception\InvalidGridIdException;
use F0ska\AutoGridBundle\Metadata\DefinitionProvider;
use F0ska\AutoGridBundle\Model\AutoGrid;
use F0ska\AutoGridBundle\Service\RequestService;
use F0ska\AutoGridBundle\ValueObject\AutoGridMode;

class AutoGridFactory
{
    public function __construct(
        private readonly DefinitionProvider $definitionProvider,
        private readonly GridIdGenerator $gridIdGenerator,
        private readonly RequestService $requestService
    ) {
    }

    /**
     * @param class-string $entityClass
     * @param string|null $gridId ASCII letters, digits, "_" and "-"; generated if null.
     * @param Comparison|Func|Andx|Orx|string|null $queryExpression
     * @param ArrayCollection<Parameter>|null $queryParameters
     * @param string|null $initialAction
     * @param array<string, int|string|array> $initialParameters
     * @param string|null $routePrefix
     * @param array<string, int|string> $routeParameters
     * @param array $customization
     * @param AutoGridMode $mode
     * @param array<string, mixed> $context
     * @return AutoGrid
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
        AutoGridMode $mode = AutoGridMode::Default,
        array $context = []
    ): AutoGrid {
        if ($gridId !== null) {
            InvalidGridIdException::check($gridId);
        }
        $definition = $this->definitionProvider->get($entityClass);
        $autoGrid = new AutoGrid(
            $gridId ?? $this->gridIdGenerator->generateGridId($definition->entityClass),
            $definition,
            $this->gridIdGenerator->generateContainerId()
        );
        $autoGrid->setQueryExpression($queryExpression);
        $autoGrid->setQueryParameters($queryParameters);
        $autoGrid->setInitialAction($initialAction);
        $autoGrid->setInitialParameters($initialParameters);
        $autoGrid->setRoutePrefix($routePrefix);
        $autoGrid->setRouteParameters($routeParameters);
        $autoGrid->setCustomizationParameters($customization);
        $autoGrid->setGridContext($context);
        $autoGrid->setMode($mode);
        $this->requestService->processRequest($autoGrid);
        return $autoGrid;
    }
}
