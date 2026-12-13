<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;
use Modules\Shared\Domain\Identity;

/**
 * Base dos tipos de identidade (UUID na coluna, value object no domínio).
 *
 * Aceita a identidade ou a string do UUID ao gravar: o ORM repassa strings em consultas com IN
 * (`findBy(['id' => [...]])`), e assim os dois caminhos funcionam.
 *
 * @template T of Identity
 */
abstract class IdentityType extends Type
{
    /** @return class-string<T> */
    abstract protected function identityClass(): string;

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getGuidTypeDeclarationSQL($column);
    }

    /** @return T|null */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Identity
    {
        $class = $this->identityClass();
        if (null === $value || $value instanceof $class) {
            return $value;
        }
        if (!\is_string($value) || !Identity::isValid($value)) {
            throw ValueNotConvertible::new($value, static::class);
        }

        return $class::fromString($value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }
        if ($value instanceof Identity) {
            if (!$value instanceof ($this->identityClass())) {
                throw InvalidType::new($value, static::class, ['null', $this->identityClass(), 'string']);
            }

            return $value->value;
        }
        if (\is_string($value) && Identity::isValid($value)) {
            return strtolower($value);
        }

        throw InvalidType::new($value, static::class, ['null', $this->identityClass(), 'string']);
    }
}
