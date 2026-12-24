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

use BackedEnum;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Exception\InvalidGridParameterException;
use Stringable;
use Throwable;

/**
 * Single-field identifier of an entity.
 *
 * Its string form is used in URLs, forms and templates. It is the readable text of the value, which equals the choice
 * value of the EntityType of Symfony, or an encoded form: a mark and the hexadecimal bytes of the database value.
 */
final readonly class EntityIdentifier
{
    private const string ENCODED_MARK = '~';

    /**
     * @param class-string $entityClass
     * @param string $type Doctrine type of the value; for an identifier that is an association, of the target's value.
     * @param self|null $target Identifier of the associated entity, if the identifier is an association.
     */
    public function __construct(
        public string $entityClass,
        public string $property,
        public string $type,
        public ?self $target = null
    ) {
    }

    /**
     * Returns null if the entity has a composite key or its Doctrine type has an SQL conversion.
     */
    public static function create(ClassMetadata $metadata, EntityManagerInterface $entityManager): ?self
    {
        if ($metadata->isIdentifierComposite) {
            return null;
        }

        $property = $metadata->getSingleIdentifierFieldName();
        if (!$metadata->hasAssociation($property)) {
            $type = $metadata->getTypeOfField($property);
            $platform = $entityManager->getConnection()->getDatabasePlatform();

            return $type === null || Type::getType($type)->convertToDatabaseValueSQL('?', $platform) !== '?'
                ? null
                : new self($metadata->getName(), $property, $type);
        }

        $target = self::create(
            $entityManager->getClassMetadata($metadata->getAssociationTargetClass($property)),
            $entityManager
        );

        return $target === null ? null : new self($metadata->getName(), $property, $target->type, $target);
    }

    /**
     * Returns the value of a record as its PHP type, null for a record without one.
     */
    public function read(object $entity, EntityManagerInterface $entityManager): mixed
    {
        $values = $entityManager->getClassMetadata($this->entityClass)->getIdentifierValues($entity);
        $value = $values[$this->property] ?? null;

        return $this->target !== null && is_object($value) ? $this->target->read($value, $entityManager) : $value;
    }

    /**
     * Returns the string form of the identifier of a record, an empty string for a record without one.
     */
    public function toString(object $entity, EntityManagerInterface $entityManager): string
    {
        return $this->format($this->read($entity, $entityManager), $entityManager);
    }

    /**
     * Returns the string form of a value of the PHP type, an empty string for null.
     *
     * @throws InvalidDefinitionException if the value has no text
     */
    public function format(mixed $value, EntityManagerInterface $entityManager): string
    {
        if ($value === null) {
            return '';
        }

        $text = is_scalar($value) || $value instanceof Stringable ? (string) $value : null;
        // The pattern matches neither an empty text nor one that starts with the mark, is not valid UTF-8 or has control
        // characters.
        if ($text !== null && preg_match('/^(?!' . self::ENCODED_MARK . ')\P{Cc}+$/Du', $text) === 1) {
            return $text;
        }

        $platform = $entityManager->getConnection()->getDatabasePlatform();
        $stored = $text === null ? null : Type::getType($this->type)->convertToDatabaseValue($value, $platform);
        if (!is_string($stored)) {
            throw new InvalidDefinitionException($this->entityClass, $this->property, sprintf(
                'an identifier of the type "%s" cannot be converted to a string.',
                get_debug_type($value)
            ));
        }

        return self::ENCODED_MARK . bin2hex($stored);
    }

    /**
     * Converts the string form to the PHP type of the identifier.
     *
     * @throws InvalidGridParameterException if the text is not the string form of a value
     */
    public function parse(string $text, EntityManagerInterface $entityManager): mixed
    {
        $type = Type::getType($this->type);
        $platform = $entityManager->getConnection()->getDatabasePlatform();
        if (preg_match('/^' . self::ENCODED_MARK . '((?:[0-9a-f]{2})*)$/D', $text, $match) === 1) {
            $conversions = [static fn(): mixed => $type->convertToPHPValue((string) hex2bin($match[1]), $platform)];
        } else {
            // Types accept a readable text as a database value or as a PHP value.
            $conversions = [
                static fn(): mixed => $type->convertToPHPValue($text, $platform),
                static fn(): mixed => $type->convertToPHPValue(
                    $type->convertToDatabaseValue($text, $platform),
                    $platform
                ),
            ];
        }
        foreach ($conversions as $convert) {
            try {
                $value = $convert();
                if ($value !== null && $this->format($value, $entityManager) === $text) {
                    return $value;
                }
            } catch (Throwable) {
                // Types report a value that they cannot convert with exceptions of their own.
            }
        }

        $this->failParse();
    }

    /**
     * Converts a record, a value of the PHP type or a string form to the PHP type of the identifier.
     *
     * @param bool $isValue Whether a text is a value of the PHP type and not a string form.
     *
     * @throws InvalidGridParameterException if it is none of them
     */
    public function normalize(mixed $value, EntityManagerInterface $entityManager, bool $isValue = false): mixed
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }
        if (is_object($value)) {
            return match (true) {
                $entityManager->getMetadataFactory()->isTransient($value::class) => $value,
                $value instanceof $this->entityClass                             => $this->read($value, $entityManager),
                default => $this->target?->normalize($value, $entityManager),
            } ?? $this->failParse();
        }
        if (is_string($value) && !$isValue) {
            return $this->parse($value, $entityManager);
        }

        $type = Type::getType($this->type);
        $platform = $entityManager->getConnection()->getDatabasePlatform();
        $converted = null;
        try {
            $converted = $type->convertToPHPValue($type->convertToDatabaseValue($value, $platform), $platform);
            // The type must not change the value, such as "7a" to 7.
            $isSame = $this->format($converted, $entityManager) === $this->format($value, $entityManager);
        } catch (Throwable) {
            $isSame = false;
        }

        return $isSame ? $converted : $this->failParse();
    }

    /**
     * Sets query parameters to one value or a list of values, given as normalize() returns them.
     *
     * @return string Placeholder to use in DQL, for a list inside IN ().
     */
    public function bind(QueryBuilder $builder, string $parameter, mixed $value): string
    {
        if (!is_array($value)) {
            $builder->setParameter($parameter, $value, $this->type);

            return ':' . $parameter;
        }

        // A query does not convert the values of a list.
        $type = Type::getType($this->type);
        $platform = $builder->getEntityManager()->getConnection()->getDatabasePlatform();
        $builder->setParameter(
            $parameter,
            array_map(static fn(mixed $item): mixed => $type->convertToDatabaseValue($item, $platform), $value),
            match ($type->getBindingType()) {
                ParameterType::INTEGER => ArrayParameterType::INTEGER,
                ParameterType::BINARY, ParameterType::LARGE_OBJECT => ArrayParameterType::BINARY,
                ParameterType::ASCII => ArrayParameterType::ASCII,
                default => ArrayParameterType::STRING,
            }
        );

        return ':' . $parameter;
    }

    private function failParse(): never
    {
        throw new InvalidGridParameterException('Invalid request parameter: invalid identifier');
    }
}
