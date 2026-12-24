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

namespace F0ska\AutoGridBundle\Search;

use Psr\Container\ContainerInterface;

class SearchServiceRegistry
{
    public function __construct(private readonly ContainerInterface $services)
    {
    }

    public function has(string $id): bool
    {
        return $this->services->has($id);
    }

    public function get(string $id): SearchServiceInterface
    {
        return $this->services->get($id);
    }
}
