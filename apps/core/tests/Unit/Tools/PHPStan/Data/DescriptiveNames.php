<?php

declare(strict_types=1);

namespace Tests\Unit\Tools\PHPStan\Data;

final class DescriptiveNames
{
    private ?object $entityManager = null;

    public function run(string $id, string $url, string $ip, string $json, string $codeChallengeS256): string
    {
        $firstStore = $_SERVER['APP_ENV'] ?? $this->entityManager;
        foreach ([$id, $url, $ip, $json, $codeChallengeS256] as $index => $value) {
        }

        return (string) $firstStore;
    }

    public static function of(string $name): self
    {
        return new self();
    }

    public function test_links_a_google_account(): void
    {
    }
}
