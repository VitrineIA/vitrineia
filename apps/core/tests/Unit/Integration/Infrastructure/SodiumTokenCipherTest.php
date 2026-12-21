<?php

declare(strict_types=1);

namespace Tests\Unit\Integration\Infrastructure;

use Modules\Integration\Infrastructure\Services\SodiumTokenCipher;
use Modules\Shared\Domain\StoreId;
use PHPUnit\Framework\TestCase;

final class SodiumTokenCipherTest extends TestCase
{
    private static function cipher(string $character = 'k'): SodiumTokenCipher
    {
        return new SodiumTokenCipher(base64_encode(str_repeat($character, 32)));
    }

    public function test_only_opens_for_the_same_store_and_key(): void
    {
        $storeId = StoreId::generate();
        $encrypted = self::cipher()->encrypt($storeId, 'token');

        self::assertSame('token', self::cipher()->decrypt($storeId, $encrypted));
        self::assertNotSame($encrypted, self::cipher()->encrypt($storeId, 'token'));
        self::assertNull(self::cipher()->decrypt(StoreId::generate(), $encrypted));
        self::assertNull(self::cipher('x')->decrypt($storeId, $encrypted));
        self::assertNull(self::cipher()->decrypt($storeId, 'token in the clear'));
    }

    public function test_refuses_to_work_without_a_valid_key(): void
    {
        $this->expectException(\LogicException::class);
        new SodiumTokenCipher('')->encrypt(StoreId::generate(), 'token');
    }
}
