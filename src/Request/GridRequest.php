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

namespace F0ska\AutoGridBundle\Request;

/**
 * Action that a request asks one grid of the page to run.
 *
 * @internal
 */
final readonly class GridRequest
{
    /**
     * @param array<array-key, mixed> $parameters Values as received.
     * @param bool $isReceived Whether the present request asks for it, and not the stored navigation or the controller.
     */
    public function __construct(
        public string $gridId,
        public string $action,
        public array $parameters,
        public bool $isReceived = false
    ) {
    }
}
