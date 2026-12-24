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

use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * Response of an action, or a template with variables.
 */
final readonly class ActionResult
{
    /**
     * @param array<string, mixed> $variables
     */
    private function __construct(
        public GridContext $grid,
        public ?Response $response = null,
        public string $template = '',
        public array $variables = []
    ) {
    }

    public static function response(GridContext $grid, Response $response): self
    {
        return new self($grid, $response);
    }

    /**
     * The variables "grid" and "view" are added.
     *
     * @param GridContext $grid Context to display, as the listeners of the events left it.
     * @param string $template Template area, such as "action.grid", or path of a template.
     * @param array<string, mixed> $variables
     */
    public static function template(GridContext $grid, string $template, array $variables = []): self
    {
        return new self($grid, null, $template, $variables);
    }
}
