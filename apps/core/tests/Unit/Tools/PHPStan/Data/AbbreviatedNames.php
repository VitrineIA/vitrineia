<?php

declare(strict_types=1);

namespace Tests\Unit\Tools\PHPStan\Data;

final class AbbreviatedNames
{
    private ?object $em = null;

    public function run(
        string $db,
    ): void {
        $userRepo = [$db];
        foreach ($userRepo as $i => $item) {
        }
        try {
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    public function second(string $storeA): void
    {
    }

    public function toDb(): void
    {
    }
}
