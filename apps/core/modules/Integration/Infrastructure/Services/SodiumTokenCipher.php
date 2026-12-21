<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Services;

use Modules\Integration\Application\Port\TokenCipher;
use Modules\Shared\Domain\StoreId;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * XChaCha20-Poly1305 with the store id as associated data: a ciphertext moved to another store does not open.
 */
final readonly class SodiumTokenCipher implements TokenCipher
{
    private const string VERSION = 'v1:';

    public function __construct(
        #[Autowire('%env(INTEGRATION_ENCRYPTION_KEY)%')] #[\SensitiveParameter] private string $encodedKey,
    ) {
    }

    public function encrypt(StoreId $storeId, #[\SensitiveParameter] string $token): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($token, $storeId->value, $nonce, $this->key());

        return self::VERSION.base64_encode($nonce.$ciphertext);
    }

    public function decrypt(StoreId $storeId, string $encryptedToken): ?string
    {
        $key = $this->key();
        $payload = str_starts_with($encryptedToken, self::VERSION) ? base64_decode(substr($encryptedToken, \strlen(self::VERSION)), true) : false;
        $nonceSize = \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        if (false === $payload || \strlen($payload) <= $nonceSize) {
            return null;
        }
        $token = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($payload, $nonceSize), $storeId->value, substr($payload, 0, $nonceSize), $key);

        return false === $token ? null : $token;
    }

    private function key(): string
    {
        $key = base64_decode($this->encodedKey, true);
        if (false === $key || \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES !== \strlen($key)) {
            throw new \LogicException('INTEGRATION_ENCRYPTION_KEY must be 32 bytes in base64 (openssl rand -base64 32).');
        }

        return $key;
    }
}
