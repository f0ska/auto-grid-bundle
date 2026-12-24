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

use F0ska\AutoGridBundle\Exception\GridAccessDeniedException;
use F0ska\AutoGridBundle\Exception\GridEntityNotFoundException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordLoader;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Action on one record that the request names.
 */
abstract class AbstractEntityAction extends AbstractAction
{
    private RecordLoader $recordLoader;

    /**
     * @internal
     */
    #[Required]
    public function setRecordLoader(RecordLoader $recordLoader): void
    {
        $this->recordLoader = $recordLoader;
    }

    public function isIdRequired(): bool
    {
        return true;
    }

    /**
     * Loads the record that the state names, inside the scope of the grid and under the row rules of the action.
     *
     * @throws InvalidGridParameterException
     * @throws GridEntityNotFoundException
     * @throws GridAccessDeniedException
     */
    protected function loadEntity(GridContext $grid): object
    {
        return $this->recordLoader->load($grid);
    }
}
