<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Security;

use Modules\IAM\Domain\ValueObject\UserId;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Firewall stateless: o usuário vem do access token. Não há sessão para recarregar.
 *
 * @implements UserProviderInterface<SecurityUser>
 */
final class NullUserProvider implements UserProviderInterface
{
    public function refreshUser(UserInterface $user): SecurityUser
    {
        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return SecurityUser::class === $class;
    }

    public function loadUserByIdentifier(string $identifier): SecurityUser
    {
        if (!UserId::isValid($identifier)) {
            throw new UserNotFoundException();
        }

        return new SecurityUser(UserId::fromString($identifier));
    }
}
