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

use Closure;
use Symfony\Component\Form\ChoiceList\Loader\AbstractChoiceLoader;

/**
 * Loads the choices of an association in search mode: those of an answer or those that a form selects.
 *
 * @internal
 */
final class AssociationChoiceLoader extends AbstractChoiceLoader
{
    /**
     * @param Closure(): list<object> $search
     * @param Closure(string[]): list<object> $find Finds the allowed records among those with the given values.
     */
    public function __construct(private readonly Closure $search, private readonly Closure $find)
    {
    }

    protected function loadChoices(): iterable
    {
        return ($this->search)();
    }

    protected function doLoadChoicesForValues(array $values, ?callable $value): array
    {
        $records = [];
        foreach (($this->find)($values) as $record) {
            $records[$value($record)] = $record;
        }

        // Symfony identifies a choice by the key of its value.
        return array_filter(array_map(static fn(string $text): ?object => $records[$text] ?? null, $values));
    }
}
