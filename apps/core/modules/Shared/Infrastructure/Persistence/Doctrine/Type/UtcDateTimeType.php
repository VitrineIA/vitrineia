<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Modules\Shared\Infrastructure\Persistence\Dates;

/**
 * TIMESTAMPTZ <-> DateTimeImmutable em UTC, **com microssegundos**.
 *
 * O `datetimetz_immutable` do DBAL grava no formato `Y-m-d H:i:sO` e perde os microssegundos,
 * o que muda ordenações e comparações de expiração. Use sempre este tipo (`utc_datetime`).
 */
final class UtcDateTimeType extends Type
{
    public const string NAME = 'utc_datetime';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getDateTimeTzTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?\DateTimeImmutable
    {
        return match (true) {
            null === $value => null,
            $value instanceof \DateTimeImmutable => $value->setTimezone(new \DateTimeZone('UTC')),
            default => Dates::fromDatabase((string) $value),
        };
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return match (true) {
            null === $value => null,
            $value instanceof \DateTimeImmutable => Dates::toDatabase($value),
            default => throw InvalidType::new($value, self::class, ['null', \DateTimeImmutable::class]),
        };
    }
}
