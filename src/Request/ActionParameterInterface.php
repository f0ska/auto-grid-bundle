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

use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;

interface ActionParameterInterface
{
    /**
     * Brings a value of a request, of the controller or of a URL to be generated into the form that the grid uses.
     *
     * @return mixed Null if the parameter has no value.
     *
     * @throws InvalidGridParameterException if the value is malformed
     */
    public function normalize(mixed $value, GridContext $grid): mixed;
}
