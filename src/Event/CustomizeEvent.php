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

use Symfony\Component\HttpFoundation\Response;

/**
 * Dispatched for every grid before its action builds a form or runs a query.
 */
final class CustomizeEvent extends AbstractGridEvent
{
    public const EVENT_NAME = 'f0ska.autogrid.customize';

    private ?Response $response = null;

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
