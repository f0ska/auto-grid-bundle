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

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Identifier of a record in its string form; the controller may also give the record or the value itself.
 *
 * @internal
 */
final class IdParameter implements ActionParameterInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function normalize(mixed $value, GridContext $grid): string
    {
        $identifier = $grid->definition->identifier;
        if (is_string($value)) {
            $identifier->parse($value, $this->entityManager);

            return $value;
        }
        if ($value === null) {
            throw new InvalidGridParameterException('Invalid request parameter: invalid identifier');
        }

        return $identifier->format($identifier->normalize($value, $this->entityManager), $this->entityManager);
    }
}
