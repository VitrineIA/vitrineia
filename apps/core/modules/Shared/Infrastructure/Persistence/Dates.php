<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence;

final class Dates
{
    public static function toDatabase(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }

    public static function toDatabaseOrNull(?\DateTimeImmutable $date): ?string
    {
        return null === $date ? null : self::toDatabase($date);
    }

    public static function fromDatabase(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value)->setTimezone(new \DateTimeZone('UTC'));
    }

    public static function fromDatabaseOrNull(mixed $value): ?\DateTimeImmutable
    {
        return \is_string($value) ? self::fromDatabase($value) : null;
    }
}
