<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Modules\IAM\Domain\Invitation;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\IAM\Domain\ValueObject\InvitationStatus;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Doctrine\Type\EmailType;
use Modules\Shared\Infrastructure\Persistence\Doctrine\Type\StoreIdType;
use Modules\Shared\Infrastructure\Persistence\Doctrine\Type\UtcDateTimeType;

final readonly class DoctrineInvitationRepository implements InvitationRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): InvitationId
    {
        return InvitationId::generate();
    }

    public function save(Invitation $invitation): void
    {
        $this->entityManager->persist($invitation);
        $this->entityManager->flush();
    }

    public function findById(InvitationId $id): ?Invitation
    {
        return $this->entityManager->find(Invitation::class, $id);
    }

    public function findByTokenHash(string $tokenHash): ?Invitation
    {
        return $this->repository()->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function findPendingFor(StoreId $storeId, Email $email, \DateTimeImmutable $now): ?Invitation
    {
        /* @var Invitation|null */
        return $this->repository()->createQueryBuilder('i')
            ->where('i.storeId = :store AND i.email = :email AND i.status = :pending AND i.expiresAt > :now')
            ->setParameter('store', $storeId, StoreIdType::NAME)
            ->setParameter('email', $email, EmailType::NAME)
            ->setParameter('pending', InvitationStatus::Pending->value)
            ->setParameter('now', $now, UtcDateTimeType::NAME)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function listPending(StoreId $storeId, \DateTimeImmutable $now): array
    {
        return $this->repository()->findBy(
            ['storeId' => $storeId, 'status' => InvitationStatus::Pending],
            ['createdAt' => 'DESC'],
        );
    }

    /** @return EntityRepository<Invitation> */
    private function repository(): EntityRepository
    {
        return $this->entityManager->getRepository(Invitation::class);
    }
}
