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

use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Grid\GridContext;

final class ExportEvent extends AbstractGridEvent
{
    public const EVENT_NAME = 'f0ska.autogrid.export_action';

    private ?string $redirectUrl = null;

    public function __construct(
        private readonly string $code,
        private readonly QueryBuilder $queryBuilder,
        GridContext $grid
    ) {
        parent::__construct($grid);
    }

    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * Returns a query for the entities to export, in their order; use addSelect() to select more.
     */
    public function getQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder;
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
