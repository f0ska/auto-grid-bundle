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

namespace F0ska\AutoGridBundle\View;

use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Prepares the value of a field; its key is its service id, which the attribute ViewService names.
 */
interface ViewServiceInterface
{
    /**
     * Prepares the value of a field for its template.
     *
     * @return array<string, mixed> Variables of the template. The bundled templates show "value"; those of choices and
     *     associations show "labels", a list of texts, and those of binary data show "size".
     */
    public function prepare(object $entity, FieldDefinition $field, GridContext $grid): array;
}
