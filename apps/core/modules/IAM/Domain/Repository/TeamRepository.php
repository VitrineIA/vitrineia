<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Repository;

use Modules\IAM\Domain\Team;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\StoreId;

interface TeamRepository
{
    public function save(Team $team): void;

    public function findByStore(StoreId $storeId): ?Team;

    /** Papel do usuário na loja, sem carregar a equipe inteira (usado em toda requisição de loja). */
    public function roleOf(StoreId $storeId, UserId $userId): ?Role;

    /**
     * @return list<array{storeId: StoreId, role: Role}>
     */
    public function membershipsOf(UserId $userId): array;
}
