<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Security;

use Modules\IAM\Domain\ValueObject\UserId;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Representação mínima do usuário autenticado para o componente Security. Não carrega o agregado.
 */
final readonly class SecurityUser implements UserInterface
{
    public function __construct(public UserId $id)
    {
    }

    /**
     * @return non-empty-string
     */
    public function getUserIdentifier(): string
    {
        \assert('' !== $this->id->value);

        return $this->id->value;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function eraseCredentials(): void
    {
    }
}
