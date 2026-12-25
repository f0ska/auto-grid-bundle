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

namespace F0ska\AutoGridBundle\Form;

use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;

/**
 * Starts the forms that a page submits to an action of its grid.
 *
 * @internal
 */
final class GridFormFactory
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public static function getName(GridContext $grid, string $prefix): string
    {
        return $prefix . '-' . $grid->id;
    }

    /**
     * @param string $prefix Start of the form name, which ends with the grid id.
     * @param object|null $entity Record that the form edits; its form has a predictable HTML id.
     */
    public function createBuilder(
        GridContext $grid,
        string $action,
        string $prefix,
        ?object $entity = null
    ): FormBuilderInterface {
        $name = self::getName($grid, $prefix);
        // The search is the only form that the application does not define.
        $type = $action === 'search' ? null : $grid->definition->formTypes[$action] ?? null;

        return $this->formFactory
            ->createNamedBuilder($name, $type ?? FormType::class, $entity, ['attr' => [
                'id' => $entity === null ? $name . uniqid('-') : $name,
                'data-turbo' => 'false',
            ]])
            ->setMethod('POST')
            ->setAction($this->urlGenerator->generate($grid, $action));
    }
}
