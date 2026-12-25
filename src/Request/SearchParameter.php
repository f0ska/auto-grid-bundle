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

/**
 * Search term and the search fields that the user chose.
 *
 * @internal
 */
final class SearchParameter implements ActionParameterInterface
{
    /**
     * @return array{term: string, fields?: list<string>}|null
     */
    public function normalize(mixed $value, GridContext $grid): ?array
    {
        if ($value === null) {
            return null;
        }
        if (!is_array($value) || !array_key_exists('term', $value)) {
            throw new InvalidGridParameterException('Invalid request parameter: search must contain a term value');
        }
        if (array_diff(array_keys($value), ['term', 'fields']) !== []) {
            throw new InvalidGridParameterException('Invalid request parameter: search contains an unsupported value');
        }
        if (!is_scalar($value['term']) && $value['term'] !== null) {
            throw new InvalidGridParameterException('Invalid request parameter: search term must be scalar');
        }

        $term = trim((string) $value['term']);
        if ($term === '') {
            return null;
        }
        $fields = $this->normalizeFields($value['fields'] ?? []);

        return ['term' => $term] + ($fields === [] ? [] : ['fields' => $fields]);
    }

    /**
     * @return list<string>
     */
    private function normalizeFields(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidGridParameterException('Invalid request parameter: search fields must be a list');
        }
        if (!array_all($value, static fn(mixed $field): bool => is_scalar($field))) {
            throw new InvalidGridParameterException('Invalid request parameter: search field must be scalar');
        }

        return array_values(array_unique(array_map(strval(...), $value)));
    }
}
