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

/**
 * Template that shows the result of an action.
 */
final readonly class ActionTemplate
{
    /**
     * @param string $template Template area, such as "action.grid", or path of a template.
     * @param array<string, mixed> $variables The variables "grid" and "view" are added if they are missing.
     */
    public function __construct(
        public string $template,
        public array $variables = []
    ) {
    }
}
