<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Shared\Domain\Clock;

/**
 * Relógio controlável nos testes. Sem horário fixado, usa o tempo real.
 * Não implementa ResetInterface de propósito: o kernel reseta serviços entre requisições.
 */
final class FrozenClock implements Clock
{
    private ?\DateTimeImmutable $now = null;

    public function now(): \DateTimeImmutable
    {
        return $this->now ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function set(\DateTimeImmutable|string $now): void
    {
        $this->now = \is_string($now) ? new \DateTimeImmutable($now, new \DateTimeZone('UTC')) : $now;
    }

    public function advance(string $interval): void
    {
        $this->now = $this->now()->modify($interval);
    }
}
