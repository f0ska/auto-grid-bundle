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

namespace F0ska\AutoGridBundle\ActionParameter;

use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Condition\InCondition;
use F0ska\AutoGridBundle\Condition\RangeCondition;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Model\FieldParameter;
use F0ska\AutoGridBundle\Model\Parameters;

class FilterParameter implements ActionParameterInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function getCode(): string
    {
        return 'filter';
    }

    public function normalize(mixed $value, Parameters $parameters): ?array
    {
        $error = $this->validate($value, $parameters);
        if ($error !== null) {
            throw new InvalidGridParameterException($error);
        }

        if (!is_array($value)) {
            return null;
        }

        foreach ($value as $key1 => $value1) {
            if (!is_string($key1)) {
                unset($value[$key1]);
                continue;
            }
            $field = $parameters->fields[$key1];
            if (is_array($value1)) {
                foreach ($value1 as $key2 => $value2) {
                    if (!is_scalar($value2)) {
                        $value[$key1][$key2] = $this->normalizeNotScalarValue($value2, $field);
                        continue;
                    }
                    $value[$key1][$key2] = strval($value2);
                }
                continue;
            }
            if (!is_scalar($value1)) {
                $value[$key1] = $this->normalizeNotScalarValue($value1, $field);
                continue;
            }
            $value[$key1] = strval($value1);
        }

        return $value ?: [];
    }

    private function validate(mixed $value, Parameters $parameters): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_array($value) || empty($value)) {
            return 'Invalid request parameter: filter must be a non-empty array';
        }
        foreach ($value as $field => $fieldValue) {
            if (!isset($parameters->fields[$field])) {
                return sprintf(
                    'Invalid request parameter: unknown filter field "%s"',
                    (string) $field
                );
            }
            $fieldParameter = $parameters->fields[$field];
            if (!$fieldParameter->canFilter || $fieldParameter->definition->filter === null) {
                return sprintf('Invalid request parameter: field "%s" is not filterable', $field);
            }
            if (!$this->isValueValid($fieldValue, $fieldParameter)) {
                return sprintf('Invalid request parameter: invalid filter value for field "%s"', $field);
            }
        }
        return null;
    }

    private function isValueValid(mixed $value, FieldParameter $field): bool
    {
        if ($this->isValueTypeValid($value)) {
            return true;
        }
        if (is_array($value)) {
            $filter = $field->definition->filter;
            $conditionAllowsArray = in_array(
                $filter?->condition,
                [RangeCondition::class, InCondition::class],
                true
            );
            if (!$conditionAllowsArray && empty($filter?->formOptions['multiple'])) {
                return false;
            }
            foreach ($value as $subValue) {
                if (!$this->isValueTypeValid($subValue)) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }

    private function isValueTypeValid(mixed $value): bool
    {
        return is_scalar($value)
            || $value === null
            || $value instanceof DateTimeInterface
            || (is_object($value) && method_exists($value, 'getId'));
    }

    private function normalizeNotScalarValue(mixed $value, FieldParameter $field): ?string
    {
        if ($value instanceof DateTimeInterface && $field->definition->fieldMapping !== null) {
            return $this->entityManager
                ->getConnection()
                ->convertToDatabaseValue($value, $field->definition->fieldMapping->type);
        }

        if (is_object($value) && !$value instanceof DateTimeInterface) {
            $metadata = $this->entityManager->getClassMetadata(get_class($value));
            $identifier = $metadata->getIdentifierValues($value);
            if (count($identifier) > 0) {
                return (string) reset($identifier);
            }
        }

        return null;
    }
}
