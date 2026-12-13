<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Repository;

use Modules\IAM\Domain\Invitation;
use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\StoreId;

interface InvitationRepository
{
    public function nextIdentity(): InvitationId;

    public function save(Invitation $invitation): void;

    public function findById(InvitationId $id): ?Invitation;

    public function findByTokenHash(string $tokenHash): ?Invitation;

    public function findPendingFor(StoreId $storeId, Email $email, \DateTimeImmutable $now): ?Invitation;

    /** @return list<Invitation> */
    public function listPending(StoreId $storeId, \DateTimeImmutable $now): array;
}
