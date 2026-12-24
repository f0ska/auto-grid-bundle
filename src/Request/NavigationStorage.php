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

use F0ska\AutoGridBundle\Service\ConfigurationService;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Keeps the last page of every grid in the session, so it stays while another grid of the page is used.
 *
 * @internal
 */
final class NavigationStorage
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ConfigurationService $configuration
    ) {
    }

    public function store(GridRequest $request): void
    {
        if ($this->configuration->canStoreNavigationInSession()) {
            $this->requestStack->getSession()->set(
                $this->getKey($request->gridId),
                [$request->action, $request->parameters]
            );
        }
    }

    public function restore(string $gridId): ?GridRequest
    {
        if (!$this->configuration->canStoreNavigationInSession()) {
            return null;
        }
        [$action, $parameters] = (array) $this->requestStack->getSession()->get($this->getKey($gridId)) + [null, null];

        return is_string($action) && is_array($parameters) ? new GridRequest($gridId, $action, $parameters) : null;
    }

    private function getKey(string $gridId): string
    {
        return 'autogrid_' . $gridId;
    }
}
