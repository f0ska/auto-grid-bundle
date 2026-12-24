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

namespace F0ska\AutoGridBundle\Definition;

/**
 * Condition and form of the filter of one field.
 */
final readonly class FilterDefinition
{
    use CopyTrait;

    /**
     * @param string $condition Service id of the filter condition.
     * @param class-string $formType
     * @param array<string, mixed> $formOptions
     * @param list<string> $additionalFields Names of other fields compared with the same value.
     * @param bool $isFormTypeGuessed Whether a form type of the grid may replace the type by its own choices.
     * @param bool $expandWhenRequired Whether a form that requires the value shows all choices at once.
     */
    public function __construct(
        public string $condition,
        public string $formType,
        public array $formOptions = [],
        public array $additionalFields = [],
        public bool $isFormTypeGuessed = false,
        public bool $expandWhenRequired = false
    ) {
    }
}
