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

use F0ska\AutoGridBundle\Exception\ViewServiceNotFoundException;
use Psr\Container\ContainerInterface;

class ViewServiceRegistry
{
    public function __construct(private readonly ContainerInterface $services)
    {
    }

    public function get(string $id): ViewServiceInterface
    {
        return $this->has($id) ? $this->services->get($id) : throw new ViewServiceNotFoundException(
            sprintf('View service "%s" not found.', $id)
        );
    }

    public function has(string $id): bool
    {
        return $this->services->has($id);
    }
}
