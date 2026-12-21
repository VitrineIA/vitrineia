<?php

declare(strict_types=1);

namespace Tests\Functional;

use Doctrine\DBAL\Connection;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;
use Tests\Support\FrozenClock;

/**
 * Base dos testes HTTP: banco de teste limpo a cada teste, helpers de autenticação e fixtures.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const string PASSWORD = 'senha-forte-123';
    protected const string FRONTEND = 'http://localhost:3000';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        /** @var \Symfony\Component\Cache\Adapter\AdapterInterface $limiterCache */
        $limiterCache = static::getContainer()->get('rate_limiter.cache');
        $limiterCache->clear();
        $this->connection()->executeStatement(
            'TRUNCATE iam_users, iam_external_identities, iam_memberships, iam_invitations, iam_one_time_tokens,
             iam_refresh_tokens, iam_oauth_states, iam_audit_events, store_stores,
             integration_connections, integration_import_runs, integration_authorization_states, integration_customers,
             integration_products, integration_orders, integration_erased_customers, integration_data_requests RESTART IDENTITY CASCADE',
        );
    }

    protected function connection(): Connection
    {
        /** @var Connection $connection */
        $connection = static::getContainer()->get('doctrine.dbal.default_connection');

        return $connection;
    }

    protected function clock(): FrozenClock
    {
        /** @var FrozenClock $clock */
        $clock = static::getContainer()->get(FrozenClock::class);

        return $clock;
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string>     $headers
     *
     * @return array<string, mixed>
     */
    protected function api(string $method, string $uri, ?array $body = null, ?string $token = null, array $headers = []): array
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        foreach ($headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }
        $this->client->request($method, $uri, server: $server, content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));

        $content = (string) $this->client->getResponse()->getContent();
        if ('' === $content) {
            return [];
        }
        /** @var array<string, mixed>|null $json */
        $json = json_decode($content, true);

        return $json ?? [];
    }

    protected function response(): Response
    {
        return $this->client->getResponse();
    }

    protected function assertStatus(int $expected): void
    {
        self::assertSame($expected, $this->response()->getStatusCode(), (string) $this->response()->getContent());
    }

    /**
     * @param array<string, mixed> $json
     */
    protected function assertError(int $status, string $code, array $json): void
    {
        $this->assertStatus($status);
        self::assertSame($code, $json['error']['code'] ?? null, (string) $this->response()->getContent());
    }

    protected function register(string $email, string $name = 'Pessoa Teste', bool $verified = true, ?string $invitationToken = null): string
    {
        $body = ['name' => $name, 'email' => $email, 'password' => self::PASSWORD];
        if (null !== $invitationToken) {
            $body['invitationToken'] = $invitationToken;
        }
        $json = $this->api('POST', '/api/auth/register', $body);
        $this->assertStatus(201);
        if ($verified) {
            $this->connection()->executeStatement('UPDATE iam_users SET email_verified_at = :now WHERE email = :e', [
                'now' => Dates::toDatabase(new \DateTimeImmutable()),
                'e' => strtolower($email),
            ]);
        }

        return (string) $json['data']['id'];
    }

    protected function login(string $email, string $password = self::PASSWORD): string
    {
        $json = $this->api('POST', '/api/auth/login', ['email' => $email, 'password' => $password]);
        $this->assertStatus(200);

        return (string) $json['accessToken'];
    }

    protected function refreshCookie(): ?string
    {
        foreach ($this->response()->headers->getCookies() as $cookie) {
            if ('vitrineia_refresh' === $cookie->getName()) {
                return $cookie->getValue();
            }
        }

        return null;
    }

    protected function createStore(string $token, string $name = 'Loja Teste'): string
    {
        $json = $this->api('POST', '/api/stores', ['name' => $name], $token);
        $this->assertStatus(201);

        return (string) $json['data']['id'];
    }

    /**
     * Cria um membro com o papel dado (convite + aceite) e devolve o access token dele.
     */
    protected function addMember(string $storeId, string $ownerToken, string $email, string $role): string
    {
        $this->register($email);
        $this->api('POST', "/api/stores/{$storeId}/invitations", ['email' => $email, 'role' => $role], $ownerToken);
        $this->assertStatus(201);
        $token = $this->lastInvitationToken();
        $memberToken = $this->login($email);
        $this->api('POST', "/api/invitations/{$token}/accept", null, $memberToken);
        $this->assertStatus(200);

        return $memberToken;
    }

    protected function lastInvitationToken(): string
    {
        return $this->tokenFromLastEmail('#/convite/([A-Za-z0-9_\-]+)#');
    }

    protected function tokenFromLastEmail(string $pattern): string
    {
        $messages = $this->getMailerMessages();
        self::assertNotEmpty($messages, 'no e-mail sent');
        $last = end($messages);
        self::assertInstanceOf(Email::class, $last);
        self::assertSame(1, preg_match($pattern, (string) $last->getTextBody(), $m), 'token not found in e-mail');

        return urldecode($m[1]);
    }
}
