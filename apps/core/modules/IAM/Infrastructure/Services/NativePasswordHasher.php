<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Services;

use Modules\IAM\Domain\Service\PasswordHasher;
use Modules\IAM\Domain\ValueObject\HashedPassword;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * Usa o hasher "auto" do Symfony (argon2id/bcrypt), configurado em security.yaml.
 */
final readonly class NativePasswordHasher implements PasswordHasher
{
    private PasswordHasherInterface $hasher;

    public function __construct(PasswordHasherFactoryInterface $factory)
    {
        $this->hasher = $factory->getPasswordHasher('iam');
    }

    public function hash(string $plain): HashedPassword
    {
        return new HashedPassword($this->hasher->hash($plain));
    }

    public function verify(HashedPassword $hash, string $plain): bool
    {
        return '' !== $plain && $this->hasher->verify($hash->value, $plain);
    }
}
