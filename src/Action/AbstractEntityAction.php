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

namespace F0ska\AutoGridBundle\Action;

use F0ska\AutoGridBundle\Access\GridAccess;
use F0ska\AutoGridBundle\Builder\EntityBuilder;
use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\GridEntityNotFoundException;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Action on one record that the request names.
 */
abstract class AbstractEntityAction extends AbstractAction
{
    public function __construct(
        private readonly EntityBuilder $entityBuilder,
        private readonly GridAccess $access
    ) {
    }

    public function isIdRequired(): bool
    {
        return true;
    }

    /**
     * Loads the record that the state names, inside the scope of the grid and under the row rules of the action.
     *
     * @throws GridEntityNotFoundException
     * @throws GridAccessDeniedException
     */
    protected function loadEntity(GridContext $grid): object
    {
        $entity = $this->entityBuilder->loadEntity($grid);
        if (!$this->access->isGranted($grid, $grid->action, $entity)) {
            throw new GridAccessDeniedException();
        }

        return $entity;
    }
}
