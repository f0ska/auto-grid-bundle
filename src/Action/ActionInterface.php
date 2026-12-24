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

use F0ska\AutoGridBundle\Access\RestrictableActionInterface;
use F0ska\AutoGridBundle\Exception\GridException;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Action of a grid; its code is the key of its tag "autogrid.action" or the index of #[AsTaggedItem].
 */
interface ActionInterface extends RestrictableActionInterface
{
    /**
     * @throws GridException to show an error page with the message
     */
    public function execute(GridContext $grid): ActionResult;

    /**
     * Whether a request without the id of a record is an error.
     */
    public function isIdRequired(): bool;

    /**
     * Whether the request may be stored and repeated while another grid of the page is used.
     *
     * False for an action that answers with a redirect, a file or JSON.
     */
    public function isNavigation(): bool;
}
