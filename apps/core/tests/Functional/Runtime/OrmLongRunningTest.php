<?php

declare(strict_types=1);

namespace Tests\Functional\Runtime;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Modules\IAM\Domain\Member;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\HashedPassword;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\StoreId;
use Modules\Store\Domain\Repository\StoreRepository;
use Modules\Store\Domain\Store;
use Tests\Functional\ApiTestCase;

/**
 * Regras do ORM num processo persistente (Swoole). Cada teste roda várias requisições no mesmo kernel
 * (disableReboot), como um worker de verdade. Se algum quebrar, leia o ADR 0007 antes de "consertar" o teste.
 */
final class OrmLongRunningTest extends ApiTestCase
{
    /** Identity map limpo entre requisições: nada de entidade velha em cache. */
    public function test_next_request_sees_changes_made_outside_the_orm(): void
    {
        $this->register('ana@loja.com', 'Ana Antes');
        $token = $this->login('ana@loja.com');
        self::assertSame('Ana Antes', $this->api('GET', '/api/me', null, $token)['user']['name'] ?? null);

        $this->connection()->executeStatement("UPDATE iam_users SET name = 'Ana Depois' WHERE email = 'ana@loja.com'");

        self::assertSame('Ana Depois', $this->api('GET', '/api/me', null, $token)['user']['name'] ?? null);
    }

    /** Um flush que falhou fecha o EntityManager; a requisição seguinte precisa de um novo. */
    public function test_worker_recovers_after_a_failed_flush_closes_the_entity_manager(): void
    {
        $this->register('ana@loja.com');
        $token = $this->login('ana@loja.com');
        $this->createStore($token, 'Loja Repetida');

        $entityManager = $this->entityManager();
        $repository = static::getContainer()->get(StoreRepository::class);
        \assert($repository instanceof StoreRepository);
        $duplicate = Store::create(StoreId::generate(), 'Outra', 'loja-repetida', StoreId::generate()->value, new \DateTimeImmutable());
        try {
            $repository->save($duplicate);
            self::fail('Era esperado erro de slug duplicado.');
        } catch (UniqueConstraintViolationException) {
        }
        self::assertFalse($entityManager->isOpen(), 'O Doctrine fecha o EntityManager depois de um flush com erro.');

        $this->createStore($token, 'Loja Nova');
        self::assertTrue($this->entityManager()->isOpen());
    }

    /** Alteração feita em memória e não salva numa requisição não pode ir para o banco no flush da seguinte. */
    public function test_unsaved_changes_do_not_leak_into_next_request_flush(): void
    {
        $this->register('ana@loja.com');
        $token = $this->login('ana@loja.com');
        $before = $this->connection()->fetchOne("SELECT password_hash FROM iam_users WHERE email = 'ana@loja.com'");

        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findByEmail(new Email('ana@loja.com'));
        self::assertNotNull($user);
        $user->changePassword(new HashedPassword('nao-salvo'), new \DateTimeImmutable());

        // A próxima requisição faz flush (cria a loja). O usuário alterado acima não pode ir junto.
        $this->createStore($token);

        self::assertSame($before, $this->connection()->fetchOne("SELECT password_hash FROM iam_users WHERE email = 'ana@loja.com'"));
    }

    /** Rollback desfaz o banco e limpa a memória: a entidade não fica "salva" no identity map. */
    public function test_rollback_clears_the_entity_manager(): void
    {
        $this->register('ana@loja.com');
        $transaction = static::getContainer()->get(TransactionManager::class);
        $repository = static::getContainer()->get(StoreRepository::class);
        \assert($transaction instanceof TransactionManager && $repository instanceof StoreRepository);
        $store = Store::create(StoreId::generate(), 'Desfeita', 'desfeita', StoreId::generate()->value, new \DateTimeImmutable());

        try {
            $transaction->run(static function () use ($repository, $store): void {
                $repository->save($store);
                throw new \RuntimeException('falha depois do save');
            });
        } catch (\RuntimeException) {
        }

        self::assertFalse($this->entityManager()->contains($store));
        self::assertNull($repository->findById($store->id));
        self::assertFalse($this->connection()->fetchOne("SELECT 1 FROM store_stores WHERE slug = 'desfeita'"));
    }

    /**
     * Membros que entram no mesmo instante mantêm a ordem de entrada (PK física), e uma mudança feita
     * por fora depois que o Team foi carregado aparece na requisição seguinte.
     */
    public function test_team_keeps_join_order_and_reflects_external_role_change(): void
    {
        $this->register('dona@loja.com');
        $owner = $this->login('dona@loja.com');
        $store = $this->createStore($owner);
        $this->addMember($store, $owner, 'b@loja.com', 'manager');
        $this->addMember($store, $owner, 'c@loja.com', 'manager');

        $teams = static::getContainer()->get(TeamRepository::class);
        \assert($teams instanceof TeamRepository);
        $team = $teams->findByStore(StoreId::fromString($store));
        self::assertNotNull($team);
        $ids = array_map(static fn (Member $member) => $member->userId->value, $team->members());
        $expected = $this->connection()->fetchFirstColumn(
            "SELECT uuid FROM iam_users WHERE email IN ('dona@loja.com', 'b@loja.com', 'c@loja.com') ORDER BY id",
        );
        self::assertSame($expected, $ids);

        $this->connection()->executeStatement("UPDATE iam_memberships SET role = 'owner' WHERE user_uuid = (SELECT uuid FROM iam_users WHERE email = 'c@loja.com')");
        $roles = array_column($this->api('GET', "/api/stores/{$store}/members", null, $owner)['data'] ?? [], 'role', 'email');
        self::assertSame('owner', $roles['c@loja.com'] ?? null);
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
