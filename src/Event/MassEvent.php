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

final class MassEvent extends AbstractGridEvent
{
    public const EVENT_NAME = 'f0ska.autogrid.mass_action';

    private ?string $redirectUrl = null;

    /**
     * @param string $code
     * @param list<mixed> $ids
     */
    public function __construct(
        private readonly string $code,
        private readonly array $ids,
        GridContext $grid
    ) {
        parent::__construct($grid);
    }

    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @return list<mixed> Identifiers of records in the scope for which the row rules allow the action.
     */
    public function getIds(): array
    {
        return $this->ids;
    }

    public function getRedirectUrl(): ?string
    {
        return $this->redirectUrl;
    }

    public function setRedirectUrl(?string $redirectUrl): void
    {
        $this->redirectUrl = $redirectUrl;
    }
}
