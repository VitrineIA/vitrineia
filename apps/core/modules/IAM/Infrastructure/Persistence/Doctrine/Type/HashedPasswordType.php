<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Modules\IAM\Domain\ValueObject\HashedPassword;

final class HashedPasswordType extends Type
{
    public const string NAME = 'hashed_password';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 255] + $column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?HashedPassword
    {
        return null === $value || $value instanceof HashedPassword ? $value : new HashedPassword((string) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return match (true) {
            null === $value => null,
            $value instanceof HashedPassword => $value->value,
            default => throw InvalidType::new($value, self::class, ['null', HashedPassword::class]),
        };
    }
}
