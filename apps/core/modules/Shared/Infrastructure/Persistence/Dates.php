<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence;

final class Dates
{
    public static function toDb(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.uP');
    }

    public static function toDbOrNull(?\DateTimeImmutable $date): ?string
    {
        return null === $date ? null : self::toDb($date);
    }

    public static function fromDb(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value)->setTimezone(new \DateTimeZone('UTC'));
    }

    public static function fromDbOrNull(mixed $value): ?\DateTimeImmutable
    {
        return \is_string($value) ? self::fromDb($value) : null;
    }
}
