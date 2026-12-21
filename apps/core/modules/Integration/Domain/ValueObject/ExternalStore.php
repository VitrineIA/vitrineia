<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\ValueObject;

/** The store as the platform describes it. */
final readonly class ExternalStore
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $url,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
