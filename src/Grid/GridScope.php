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

namespace F0ska\AutoGridBundle\Grid;

use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Parameter;

/**
 * Records that the controller lets a grid use.
 */
final readonly class GridScope
{
    public Expr\Comparison|Expr\Func|Expr\Andx|Expr\Orx|string|null $expression;

    /** @var list<Parameter> */
    public array $parameters;

    /**
     * @param Expr\Comparison|Expr\Func|Expr\Andx|Expr\Orx|string|null $expression Condition on the records.
     * @param iterable<Parameter> $parameters Parameters of the condition.
     * @param array<string, mixed> $context Fixed values by field; a new record receives them.
     */
    public function __construct(
        Expr\Comparison|Expr\Func|Expr\Andx|Expr\Orx|string|null $expression = null,
        iterable $parameters = [],
        public array $context = []
    ) {
        $this->expression = is_object($expression) ? clone $expression : $expression;
        $copies = [];
        foreach ($parameters as $parameter) {
            $copies[] = clone $parameter;
        }
        $this->parameters = $copies;
    }

    /**
     * Returns a copy with other values, named as the constructor arguments.
     */
    public function with(mixed ...$changes): self
    {
        return new self(...[...get_object_vars($this), ...$changes]);
    }
}
