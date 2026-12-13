<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

final readonly class AuditEntry
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $id,
        public string $action,
        public ?string $actorId,
        public ?string $targetId,
        public array $metadata,
        public ?string $ip,
        public ?string $userAgent,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
