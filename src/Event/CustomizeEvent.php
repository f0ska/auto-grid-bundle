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

namespace F0ska\AutoGridBundle\Event;

use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dispatched for every grid before its action builds a form or runs a query.
 */
final class CustomizeEvent extends AbstractGridEvent
{
    public const EVENT_NAME = 'f0ska.autogrid.customize';

    private ?Response $response = null;

    /**
     * @param GridContext $grid Context with the action code of the page that the request belongs to.
     */
    public function __construct(GridContext $grid, private readonly string $requestedAction)
    {
        parent::__construct($grid);
    }

    /**
     * Returns the code of the action that will run, such as "export"; the action of the context is then "grid", so what
     * a listener sets for a page also holds for its filter, search, export and mass actions.
     */
    public function getRequestedAction(): string
    {
        return $this->requestedAction;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }

    /**
     * Ends the request of the grid; its action does not run.
     */
    public function setResponse(Response $response): void
    {
        $this->response = $response;
    }
}
