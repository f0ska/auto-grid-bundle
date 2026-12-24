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

use F0ska\AutoGridBundle\Condition\FilterConditionInterface;
use Psr\Container\ContainerInterface;

class FilterConditionListService
{
    public function __construct(private readonly ContainerInterface $conditions)
    {
    }

    public function has(string $id): bool
    {
        return $this->conditions->has($id);
    }

    public function get(string $id): FilterConditionInterface
    {
        return $this->conditions->get($id);
    }
}
