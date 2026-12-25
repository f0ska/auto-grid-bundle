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

final class BinaryViewService implements ViewServiceInterface
{
    public function __construct(private readonly FieldValueReader $valueReader)
    {
    }

    public function prepare(object $entity, FieldDefinition $field, GridContext $grid): array
    {
        $value = $this->valueReader->read($entity, $field);

        return [
            'value' => $value,
            'size'  => match (true) {
                is_string($value) => $this->formatSize(strlen($value)),
                is_resource($value) => $this->formatSize(fstat($value)['size']),
                default => '-',
            },
        ];
    }

    private function formatSize(int|float $size): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($size <= 1024) {
                break;
            }
            $size /= 1024;
        }

        return sprintf('%s %s', round($size, 2), $unit);
    }
}
