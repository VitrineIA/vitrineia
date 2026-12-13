<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\User;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Email;

/**
 * User é mapeado pelo ORM. As identidades externas (array no domínio) são entidades próprias
 * (iam_external_identities) que este repositório carrega e sincroniza: o Domain não usa Collection do Doctrine.
 */
final readonly class DoctrineUserRepository implements UserRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): UserId
    {
        return UserId::generate();
    }

    public function save(User $user): void
    {
        // O usuário primeiro: as identidades têm FK para iam_users e o ORM não ordena entidades sem associação.
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Remoções antes das inclusões: desvincular e vincular de novo o mesmo provedor gera a mesma chave.
        $stored = $this->entityManager->getRepository(ExternalIdentity::class)->findBy(['userId' => $user->id]);
        $removed = false;
        foreach ($stored as $identity) {
            if (($user->externalIdentities[$identity->provider] ?? null) !== $identity) {
                $this->entityManager->remove($identity);
                $removed = true;
            }
        }
        if ($removed) {
            $this->entityManager->flush();
        }

        foreach ($user->externalIdentities as $identity) {
            $this->entityManager->persist($identity);
        }
        $this->entityManager->flush();
    }

    public function findById(UserId $id): ?User
    {
        return $this->withIdentities($this->entityManager->find(User::class, $id));
    }

    public function findByEmail(Email $email): ?User
    {
        return $this->withIdentities($this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]));
    }

    public function findByExternalIdentity(string $provider, string $subject): ?User
    {
        $identity = $this->entityManager->getRepository(ExternalIdentity::class)->findOneBy(['provider' => $provider, 'subject' => $subject]);

        return null === $identity ? null : $this->findById($identity->userId);
    }

    public function findManyByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $users = [];
        foreach ($this->entityManager->getRepository(User::class)->findBy(['id' => array_map(static fn (UserId $id) => $id->value, $ids)]) as $user) {
            $users[$user->id->value] = $user;
        }
        $this->loadIdentities($users);

        return $users;
    }

    private function withIdentities(?User $user): ?User
    {
        if (null !== $user) {
            $this->loadIdentities([$user]);
        }

        return $user;
    }

    /**
     * Preenche `externalIdentities` só de quem acabou de vir do banco. Um User já em memória
     * (mesma requisição, identity map) mantém o estado atual, inclusive mudanças ainda não salvas.
     *
     * @param array<User> $users
     */
    private function loadIdentities(array $users): void
    {
        $property = new \ReflectionProperty(User::class, 'externalIdentities');
        $pending = [];
        foreach ($users as $user) {
            if (!$property->isInitialized($user)) {
                $pending[$user->id->value] = [];
            }
        }
        if ([] === $pending) {
            return;
        }

        $identities = $this->entityManager->getRepository(ExternalIdentity::class)->findBy(['userId' => array_keys($pending)]);
        foreach ($identities as $identity) {
            $pending[$identity->userId->value][$identity->provider] = $identity;
        }
        foreach ($users as $user) {
            if (isset($pending[$user->id->value])) {
                $property->setValue($user, $pending[$user->id->value]);
            }
        }
    }
}
