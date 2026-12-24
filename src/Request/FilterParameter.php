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

use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;

/**
 * Filter values by field name, as texts or lists of texts.
 */
final class FilterParameter implements ActionParameterInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return array<string, string|array<string>|null>|null
     */
    public function normalize(mixed $value, GridContext $grid): ?array
    {
        if ($value === null) {
            return null;
        }
        if (!is_array($value) || empty($value)) {
            throw new InvalidGridParameterException('Invalid request parameter: filter must be a non-empty array');
        }

        $filter = [];
        foreach ($value as $name => $fieldValue) {
            $type = $grid->fields[$name]->fieldMapping->type ?? null;
            $filter[$name] = is_array($fieldValue)
                ? array_filter(
                    array_map(fn(mixed $item): ?string => $this->toText($item, $type, (string) $name), $fieldValue),
                    static fn(?string $item): bool => $item !== null
                )
                : $this->toText($fieldValue, $type, (string) $name);
        }

        return $filter;
    }

    /**
     * @param string|null $type Doctrine type of the field.
     */
    private function toText(mixed $value, ?string $type, string $name): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_scalar($value)) {
            return (string) $value;
        }
        if ($value instanceof DateTimeInterface && $type !== null) {
            return $this->entityManager->getConnection()->convertToDatabaseValue($value, $type);
        }
        if (is_object($value) && !$this->entityManager->getMetadataFactory()->isTransient($value::class)) {
            $identifier = $this->entityManager->getClassMetadata($value::class)->getIdentifierValues($value);
            if ($identifier !== []) {
                return (string) reset($identifier);
            }
        }

        throw new InvalidGridParameterException(sprintf(
            'Invalid request parameter: invalid filter value for field "%s"',
            $name
        ));
    }
}
