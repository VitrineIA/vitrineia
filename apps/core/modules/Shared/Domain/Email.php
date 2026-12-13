<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

final class Email extends ValueObject implements \Stringable
{
    public readonly string $value;

    public function __construct(string $value)
    {
        $normalized = mb_strtolower(trim($value));
        if (false === filter_var($normalized, \FILTER_VALIDATE_EMAIL) || mb_strlen($normalized) > 254) {
            throw new \InvalidArgumentException("Invalid e-mail: {$value}");
        }
        $this->value = $normalized;
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
