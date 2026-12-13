<?php

declare(strict_types=1);

namespace Tests\Functional\IAM;

use Tests\Functional\ApiTestCase;

final class AuthTest extends ApiTestCase
{
    public function test_health(): void
    {
        $json = $this->api('GET', '/health');

        $this->assertStatus(200);
        self::assertSame('ok', $json['database']);
    }

    public function test_register_sends_verification_and_verify_email(): void
    {
        $json = $this->api('POST', '/api/auth/register', ['name' => 'Ana Lojista', 'email' => 'Ana@Loja.com', 'password' => self::PASSWORD]);

        $this->assertStatus(201);
        self::assertSame('ana@loja.com', $json['data']['email']);
        self::assertFalse($json['data']['emailVerified']);
        self::assertArrayNotHasKey('password', $json['data']);

        $token = $this->tokenFromLastEmail('#token=([A-Za-z0-9_\-%]+)#');
        $this->api('POST', '/api/auth/email/verify', ['token' => $token]);
        $this->assertStatus(204);

        $me = $this->api('GET', '/api/me', null, $this->login('ana@loja.com'));
        self::assertTrue($me['user']['emailVerified']);

        $json = $this->api('POST', '/api/auth/email/verify', ['token' => $token]);
        $this->assertError(400, 'invalid_token', $json);
    }

    public function test_register_validation_and_duplicates(): void
    {
        $json = $this->api('POST', '/api/auth/register', ['name' => 'A', 'email' => 'nao-e-email', 'password' => '123']);
        $this->assertError(422, 'validation_failed', $json);
        self::assertArrayHasKey('email', $json['error']['details']);
        self::assertArrayHasKey('password', $json['error']['details']);

        $this->register('dup@loja.com');
        $json = $this->api('POST', '/api/auth/register', ['name' => 'Outra', 'email' => 'DUP@loja.com', 'password' => self::PASSWORD]);
        $this->assertError(409, 'email_taken', $json);
    }

    public function test_login_failure_is_generic(): void
    {
        $this->register('ana@loja.com');

        $wrong = $this->api('POST', '/api/auth/login', ['email' => 'ana@loja.com', 'password' => 'errada-123']);
        $this->assertError(401, 'invalid_credentials', $wrong);
        $unknown = $this->api('POST', '/api/auth/login', ['email' => 'ninguem@loja.com', 'password' => 'errada-123']);
        $this->assertError(401, 'invalid_credentials', $unknown);
        self::assertSame($wrong['error']['message'], $unknown['error']['message']);
    }

    public function test_login_sets_refresh_cookie_and_returns_access_token(): void
    {
        $this->register('ana@loja.com');
        $json = $this->api('POST', '/api/auth/login', ['email' => 'ana@loja.com', 'password' => self::PASSWORD]);

        $this->assertStatus(200);
        self::assertSame('Bearer', $json['tokenType']);
        self::assertSame(900, $json['expiresIn']);
        $cookie = null;
        foreach ($this->response()->headers->getCookies() as $responseCookie) {
            if ('vitrineia_refresh' === $responseCookie->getName()) {
                $cookie = $responseCookie;
            }
        }
        self::assertNotNull($cookie);
        self::assertTrue($cookie->isHttpOnly());
        self::assertSame('lax', $cookie->getSameSite());
        self::assertSame('/api/auth', $cookie->getPath());
    }

    public function test_me_requires_valid_token(): void
    {
        $this->assertError(401, 'unauthenticated', $this->api('GET', '/api/me'));
        $this->assertError(401, 'unauthenticated', $this->api('GET', '/api/me', null, 'lixo.lixo.lixo'));
    }

    public function test_refresh_rotates_and_reuse_revokes_family(): void
    {
        $this->register('ana@loja.com');
        $this->login('ana@loja.com');
        $first = (string) $this->refreshCookie();

        $json = $this->api('POST', '/api/auth/refresh', null, null, ['Origin' => self::FRONTEND]);
        $this->assertStatus(200);
        self::assertNotEmpty($json['accessToken']);
        $second = (string) $this->refreshCookie();
        self::assertNotSame($first, $second);

        // Reuso do token antigo: possível roubo, revoga a família inteira
        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie('vitrineia_refresh', $first, null, '/api/auth'));
        $this->assertError(401, 'unauthenticated', $this->api('POST', '/api/auth/refresh'));

        $this->client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie('vitrineia_refresh', $second, null, '/api/auth'));
        $this->assertError(401, 'unauthenticated', $this->api('POST', '/api/auth/refresh'));
    }

    public function test_refresh_rejects_foreign_origin(): void
    {
        $this->register('ana@loja.com');
        $this->login('ana@loja.com');

        $this->assertError(403, 'forbidden', $this->api('POST', '/api/auth/refresh', null, null, ['Origin' => 'https://evil.example']));
    }

    public function test_refresh_expires_after_30_days(): void
    {
        $this->register('ana@loja.com');
        $this->login('ana@loja.com');
        $this->clock()->advance('+31 days');

        $this->assertError(401, 'unauthenticated', $this->api('POST', '/api/auth/refresh'));
    }

    public function test_logout_revokes_refresh_token(): void
    {
        $this->register('ana@loja.com');
        $this->login('ana@loja.com');
        $cookie = (string) $this->refreshCookie();

        $this->api('POST', '/api/auth/logout');
        $this->assertStatus(204);

        $this->client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie('vitrineia_refresh', $cookie, null, '/api/auth'));
        $this->assertError(401, 'unauthenticated', $this->api('POST', '/api/auth/refresh'));
    }

    public function test_forgot_password_does_not_leak_accounts_and_reset_works(): void
    {
        $this->register('ana@loja.com');
        $this->login('ana@loja.com');
        $oldRefresh = (string) $this->refreshCookie();

        $this->api('POST', '/api/auth/password/forgot', ['email' => 'ninguem@loja.com']);
        $this->assertStatus(202);
        $this->api('POST', '/api/auth/password/forgot', ['email' => 'ana@loja.com']);
        $this->assertStatus(202);

        $token = $this->tokenFromLastEmail('#token=([A-Za-z0-9_\-%]+)#');
        $this->api('POST', '/api/auth/password/reset', ['token' => $token, 'password' => 'nova-senha-456']);
        $this->assertStatus(204);

        // Token de uso único
        $this->assertError(400, 'invalid_token', $this->api('POST', '/api/auth/password/reset', ['token' => $token, 'password' => 'outra-senha-789']));
        // Sessões antigas encerradas
        $this->client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie('vitrineia_refresh', $oldRefresh, null, '/api/auth'));
        $this->assertError(401, 'unauthenticated', $this->api('POST', '/api/auth/refresh'));

        $this->login('ana@loja.com', 'nova-senha-456');
    }

    public function test_reset_token_expires(): void
    {
        $this->register('ana@loja.com');
        $this->api('POST', '/api/auth/password/forgot', ['email' => 'ana@loja.com']);
        $token = $this->tokenFromLastEmail('#token=([A-Za-z0-9_\-%]+)#');
        $this->clock()->advance('+2 hours');

        $this->assertError(400, 'invalid_token', $this->api('POST', '/api/auth/password/reset', ['token' => $token, 'password' => 'nova-senha-456']));
    }

    public function test_change_password_requires_current(): void
    {
        $this->register('ana@loja.com');
        $token = $this->login('ana@loja.com');

        $this->assertError(401, 'invalid_credentials', $this->api('POST', '/api/me/password', ['currentPassword' => 'errada-000', 'newPassword' => 'nova-senha-456'], $token));
        $this->api('POST', '/api/me/password', ['currentPassword' => self::PASSWORD, 'newPassword' => 'nova-senha-456'], $token);
        $this->assertStatus(204);
        $this->login('ana@loja.com', 'nova-senha-456');
    }

    public function test_login_is_rate_limited(): void
    {
        $this->register('ana@loja.com');
        for ($attempt = 0; $attempt < 5; ++$attempt) {
            $this->api('POST', '/api/auth/login', ['email' => 'ana@loja.com', 'password' => 'errada-123']);
        }

        $json = $this->api('POST', '/api/auth/login', ['email' => 'ana@loja.com', 'password' => self::PASSWORD]);
        $this->assertError(429, 'too_many_requests', $json);
    }
}
