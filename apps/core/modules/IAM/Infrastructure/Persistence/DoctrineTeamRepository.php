<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Modules\IAM\Domain\Member;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Team;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Reflector;

/**
 * O agregado Team não tem tabela: é o conjunto de Members da loja (iam_memberships), que são entidades do ORM.
 * O repositório monta o Team com os Members gerenciados e, ao salvar, sincroniza inclusões e remoções.
 */
final readonly class DoctrineTeamRepository implements TeamRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function save(Team $team): void
    {
        $current = [];
        foreach ($team->members() as $member) {
            $current[$member->userId->value] = $member;
        }

        // Remoções antes das inclusões: remover e readicionar a mesma pessoa gera a mesma chave.
        $removed = false;
        foreach ($this->entityManager->getRepository(Member::class)->findBy(['storeId' => $team->storeId]) as $stored) {
            if (($current[$stored->userId->value] ?? null) !== $stored) {
                $this->entityManager->remove($stored);
                $removed = true;
            }
        }
        if ($removed) {
            $this->entityManager->flush();
        }

        foreach ($current as $member) {
            $this->entityManager->persist($member);
        }
        $this->entityManager->flush();
    }

    public function findByStore(StoreId $storeId): ?Team
    {
        // SQL nativo para ordenar também pela PK física (id), que não é mapeada: ordem estável entre membros
        // que entraram no mesmo instante. O resultado continua sendo de entidades gerenciadas.
        $resultSetMapping = new ResultSetMappingBuilder($this->entityManager);
        $resultSetMapping->addRootEntityFromClassMetadata(Member::class, 'm');
        /** @var list<Member> $rows */
        $rows = $this->entityManager->createNativeQuery(
            'SELECT '.$resultSetMapping->generateSelectClause().' FROM iam_memberships m WHERE m.store_uuid = :store ORDER BY m.joined_at, m.id',
            $resultSetMapping,
        )->setParameter('store', $storeId->value)->getResult();

        if ([] === $rows) {
            return null;
        }

        $members = [];
        foreach ($rows as $member) {
            $members[$member->userId->value] = $member;
        }

        return Reflector::hydrate(Team::class, ['storeId' => $storeId, 'members' => $members]);
    }

    public function roleOf(StoreId $storeId, UserId $userId): ?Role
    {
        return $this->entityManager->find(Member::class, ['storeId' => $storeId, 'userId' => $userId])?->role;
    }

    public function membershipsOf(UserId $userId): array
    {
        // Leitura simples: DBAL direto (lado de leitura não precisa do ORM).
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT store_uuid, role FROM iam_memberships WHERE user_uuid = :user ORDER BY joined_at, id',
            ['user' => $userId->value],
        );

        return array_map(
            static fn (array $row) => ['storeId' => StoreId::fromString((string) $row['store_uuid']), 'role' => Role::from((string) $row['role'])],
            $rows,
        );
    }
}
