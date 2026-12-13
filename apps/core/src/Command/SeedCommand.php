<?php

declare(strict_types=1);

namespace App\Command;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Modules\IAM\Application\Command\AcceptInvitation;
use Modules\IAM\Application\Command\InviteMember;
use Modules\IAM\Application\Command\RegisterUser;
use Modules\IAM\Application\View\UserView;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Modules\Store\Application\Command\CreateStore;
use Modules\Store\Application\View\StoreView;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Dados de desenvolvimento. Credenciais de teste, nunca usar em produção.
 */
#[AsCommand(name: 'app:seed', description: 'Cria usuários e loja de demonstração (somente dev)')]
final class SeedCommand extends Command
{
    public const string PASSWORD = 'vitrineia123';

    public function __construct(
        private readonly CommandBus $commands,
        private readonly Connection $connection,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $console = new SymfonyStyle($input, $output);
        if ('prod' === ($_SERVER['APP_ENV'] ?? 'dev')) {
            $console->error('Seed não roda em produção.');

            return Command::FAILURE;
        }
        if (false !== $this->connection->fetchOne("SELECT 1 FROM iam_users WHERE email = 'owner@vitrineia.test'")) {
            $console->note('Seed já aplicado.');

            return Command::SUCCESS;
        }

        /** @var UserView $owner */
        $owner = $this->commands->dispatch(new RegisterUser('Lojista Demo', 'owner@vitrineia.test', self::PASSWORD));
        $this->markVerified($owner->id);

        /** @var StoreView $store */
        $store = $this->commands->dispatch(new CreateStore('Loja Demo', $owner->id));

        /** @var UserView $manager */
        $manager = $this->commands->dispatch(new RegisterUser('Gerente Demo', 'manager@vitrineia.test', self::PASSWORD));
        $this->markVerified($manager->id);

        $this->commands->dispatch(new InviteMember($store->id, $owner->id, 'manager@vitrineia.test', 'manager'));
        $token = 'seed-manager-invitation-token-0000';
        $this->connection->executeStatement('UPDATE iam_invitations SET token_hash = :h WHERE email = :e', ['h' => hash('sha256', $token), 'e' => 'manager@vitrineia.test']);
        $this->entityManager->clear();
        $this->commands->dispatch(new AcceptInvitation($token, $manager->id));

        $console->success([
            'Seed aplicado.',
            'Owner:   owner@vitrineia.test / '.self::PASSWORD,
            'Manager: manager@vitrineia.test / '.self::PASSWORD,
            'Loja:    Loja Demo ('.$store->id.')',
        ]);

        return Command::SUCCESS;
    }

    /**
     * Atalho de dev: escreve direto no banco. Toda escrita SQL em tabela do ORM precisa do clear() logo depois,
     * senão o próximo caso de uso recebe do identity map a versão antiga (aqui: e-mail ainda não verificado).
     */
    private function markVerified(string $userId): void
    {
        $this->connection->executeStatement('UPDATE iam_users SET email_verified_at = :now WHERE uuid = :id', ['now' => Dates::toDatabase(new \DateTimeImmutable()), 'id' => $userId]);
        $this->entityManager->clear();
    }
}
