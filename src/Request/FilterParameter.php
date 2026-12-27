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
use F0ska\AutoGridBundle\Definition\EntityIdentifier;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use F0ska\AutoGridBundle\Grid\GridContext;
use Stringable;

/**
 * Filter values by field name, as texts or lists of texts.
 *
 * @internal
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
            $field = $grid->fields[$name] ?? null;
            $identifier = $field === null ? null : $grid->definition->findIdentifier($field);
            $type = $field?->fieldMapping?->type;
            $toText = fn(mixed $item): ?string => $this->toText($item, $identifier, $type, (string) $name);
            $filter[$name] = is_array($fieldValue)
                ? array_filter(
                    array_map($toText, $fieldValue),
                    static fn(?string $item): bool => $item !== null
                )
                : $toText($fieldValue);
        }

        return $filter;
    }

    /**
     * @param EntityIdentifier|null $identifier Identifier whose values the field has.
     * @param string|null $type Doctrine type of the field.
     */
    private function toText(mixed $value, ?EntityIdentifier $identifier, ?string $type, string $name): ?string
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
        if ($identifier !== null && is_object($value)) {
            $text = $identifier->format(
                $identifier->normalize($value, $this->entityManager),
                $this->entityManager
            );
            if ($text !== '') {
                return $text;
            }
        }
        if ($value instanceof DateTimeInterface && $type !== null) {
            return $this->entityManager->getConnection()->convertToDatabaseValue($value, $type);
        }
        if (is_object($value) && !$this->entityManager->getMetadataFactory()->isTransient($value::class)) {
            $identifier = EntityIdentifier::create(
                $this->entityManager->getClassMetadata($value::class),
                $this->entityManager
            );
            $text = $identifier?->toString($value, $this->entityManager) ?? '';
            if ($text !== '') {
                return $text;
            }
        } elseif ($value instanceof Stringable) {
            return (string) $value;
        }

        throw new InvalidGridParameterException(sprintf(
            'Invalid request parameter: invalid filter value for field "%s"',
            $name
        ));
    }
}
