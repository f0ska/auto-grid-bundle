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

namespace F0ska\AutoGridBundle\Model;

use F0ska\AutoGridBundle\Grid\GridContext;
use Symfony\Component\Form\FormInterface;

/**
 * @internal
 */
final readonly class FormProcessResult
{
    /**
     * @param GridContext $grid Context that the listeners of the save event left.
     */
    public function __construct(
        public bool $success,
        public FormInterface $form,
        public GridContext $grid
    ) {
    }
}
