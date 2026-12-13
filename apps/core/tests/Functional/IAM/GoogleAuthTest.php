<?php

declare(strict_types=1);

namespace Tests\Functional\IAM;

use Modules\IAM\Application\Port\GoogleProfile;
use Tests\Functional\ApiTestCase;
use Tests\Support\FakeGoogleIdentityProvider;

final class GoogleAuthTest extends ApiTestCase
{
    private function google(): FakeGoogleIdentityProvider
    {
        /** @var FakeGoogleIdentityProvider $google */
        $google = static::getContainer()->get(FakeGoogleIdentityProvider::class);

        return $google;
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<array-key, string> query do redirect para o front
     */
    private function googleFlow(GoogleProfile $profile, array $body = [], ?string $token = null): array
    {
        $json = $this->api('POST', '/api/auth/google/url', $body, $token);
        $this->assertStatus(200);
        self::assertStringStartsWith('https://accounts.google.com/', $json['url']);
        parse_str((string) parse_url($json['url'], \PHP_URL_QUERY), $query);
        self::assertSame('S256', $query['code_challenge_method']);

        $this->google()->willReturn('code-ok', $profile);
        $this->client->request('GET', '/api/auth/google/callback?'.http_build_query(['state' => $query['state'], 'code' => 'code-ok']));

        return $this->callbackQuery();
    }

    /** @return array<array-key, string> */
    private function callbackQuery(): array
    {
        $this->assertStatus(302);
        $location = (string) $this->response()->headers->get('Location');
        self::assertStringStartsWith(self::FRONTEND.'/auth/callback?', $location);
        parse_str((string) parse_url($location, \PHP_URL_QUERY), $query);

        return array_map(static fn ($value): string => \is_string($value) ? $value : '', $query);
    }

    public function test_new_user_signs_up_with_google(): void
    {
        $query = $this->googleFlow(new GoogleProfile('sub-123', 'Nova@Gmail.com', true, 'Nova Pessoa'), ['redirectTo' => '/equipe']);

        self::assertSame('success', $query['status']);
        self::assertSame('/equipe', $query['redirectTo']);
        self::assertNotNull($this->refreshCookie());

        $json = $this->api('POST', '/api/auth/refresh', null, null, ['Origin' => self::FRONTEND]);
        $me = $this->api('GET', '/api/me', null, $json['accessToken']);
        self::assertSame('nova@gmail.com', $me['user']['email']);
        self::assertTrue($me['user']['emailVerified']);
        self::assertTrue($me['user']['googleLinked']);
        self::assertFalse($me['user']['hasPassword']);
    }

    public function test_returning_user_matched_by_subject_not_email(): void
    {
        $this->googleFlow(new GoogleProfile('sub-123', 'antigo@gmail.com', true, 'Ana'));
        $query = $this->googleFlow(new GoogleProfile('sub-123', 'novo-email@gmail.com', true, 'Ana'));

        self::assertSame('success', $query['status']);
        self::assertSame(1, (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM iam_users'));
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $query = $this->googleFlow(new GoogleProfile('sub-1', 'x@gmail.com', false, 'X'));

        self::assertSame('error', $query['status']);
        self::assertSame('email_not_verified', $query['reason']);
        self::assertNull($this->refreshCookie());
    }

    public function test_invalid_or_reused_state_is_rejected(): void
    {
        $this->client->request('GET', '/api/auth/google/callback?state=forjado&code=x');
        self::assertSame('invalid_state', $this->callbackQuery()['reason']);

        $json = $this->api('POST', '/api/auth/google/url', []);
        parse_str((string) parse_url($json['url'], \PHP_URL_QUERY), $query);
        $this->google()->willReturn('c', new GoogleProfile('sub-9', 'a@gmail.com', true, 'A'));
        $this->client->request('GET', '/api/auth/google/callback?'.http_build_query(['state' => $query['state'], 'code' => 'c']));
        self::assertSame('success', $this->callbackQuery()['status']);
        $this->client->request('GET', '/api/auth/google/callback?'.http_build_query(['state' => $query['state'], 'code' => 'c']));
        self::assertSame('invalid_state', $this->callbackQuery()['reason']);
    }

    public function test_user_denied_consent(): void
    {
        $json = $this->api('POST', '/api/auth/google/url', []);
        parse_str((string) parse_url($json['url'], \PHP_URL_QUERY), $query);
        $this->client->request('GET', '/api/auth/google/callback?'.http_build_query(['state' => $query['state'], 'error' => 'access_denied']));

        self::assertSame('google_denied', $this->callbackQuery()['reason']);
    }

    public function test_short_google_name_falls_back_to_email(): void
    {
        $this->googleFlow(new GoogleProfile('sub-1', 'joana.silva@gmail.com', true, 'J'));

        self::assertSame('joana.silva', $this->connection()->fetchOne('SELECT name FROM iam_users'));
    }

    public function test_external_redirect_is_ignored(): void
    {
        $query = $this->googleFlow(new GoogleProfile('sub-1', 'a@gmail.com', true, 'A'), ['redirectTo' => '//evil.example/x']);

        self::assertArrayNotHasKey('redirectTo', $query);
    }

    public function test_google_claim_discards_password_of_unverified_squatter(): void
    {
        // Atacante cadastra o e-mail da vítima com senha e nunca verifica
        $this->register('vitima@gmail.com', 'Atacante', verified: false);
        $this->login('vitima@gmail.com');

        // Vítima entra com Google (e-mail comprovado)
        self::assertSame('success', $this->googleFlow(new GoogleProfile('sub-v', 'vitima@gmail.com', true, 'Vítima'))['status']);

        $this->assertError(401, 'invalid_credentials', $this->api('POST', '/api/auth/login', ['email' => 'vitima@gmail.com', 'password' => self::PASSWORD]));
    }

    public function test_verified_password_account_gets_google_linked(): void
    {
        $this->register('ana@gmail.com');
        self::assertSame('success', $this->googleFlow(new GoogleProfile('sub-a', 'ana@gmail.com', true, 'Ana'))['status']);

        $me = $this->api('GET', '/api/me', null, $this->login('ana@gmail.com'));
        self::assertTrue($me['user']['googleLinked']);
        self::assertTrue($me['user']['hasPassword']);
    }

    public function test_link_and_unlink_from_account(): void
    {
        $this->register('ana@loja.com');
        $token = $this->login('ana@loja.com');

        $this->assertError(401, 'unauthenticated', $this->api('POST', '/api/auth/google/url', ['intent' => 'link']));
        $query = $this->googleFlow(new GoogleProfile('sub-a', 'outro-email@gmail.com', true, 'Ana'), ['intent' => 'link'], $token);
        self::assertSame('success', $query['status']);
        self::assertSame('link', $query['intent']);

        self::assertTrue($this->api('GET', '/api/me', null, $token)['user']['googleLinked']);
        $this->api('DELETE', '/api/me/google', null, $token);
        $this->assertStatus(204);
        self::assertFalse($this->api('GET', '/api/me', null, $token)['user']['googleLinked']);
    }

    public function test_cannot_link_google_account_owned_by_someone_else(): void
    {
        $this->googleFlow(new GoogleProfile('sub-x', 'x@gmail.com', true, 'X'));
        $this->client->getCookieJar()->clear();
        $this->register('ana@loja.com');
        $token = $this->login('ana@loja.com');

        $query = $this->googleFlow(new GoogleProfile('sub-x', 'x@gmail.com', true, 'X'), ['intent' => 'link'], $token);
        self::assertSame('google_account_in_use', $query['reason']);
    }

    public function test_google_only_user_cannot_unlink_last_method(): void
    {
        $this->googleFlow(new GoogleProfile('sub-1', 'a@gmail.com', true, 'A'));
        $token = $this->api('POST', '/api/auth/refresh')['accessToken'];

        $this->assertError(409, 'last_login_method', $this->api('DELETE', '/api/me/google', null, $token));

        // Define uma senha (sem senha atual) e então pode desvincular
        $this->api('POST', '/api/me/password', ['newPassword' => 'senha-nova-123'], $token);
        $this->assertStatus(204);
        $this->api('DELETE', '/api/me/google', null, $token);
        $this->assertStatus(204);
    }

    public function test_invitation_email_mismatch_on_google_signup(): void
    {
        $this->register('dona@loja.com');
        $owner = $this->login('dona@loja.com');
        $store = $this->createStore($owner);
        $this->api('POST', "/api/stores/{$store}/invitations", ['email' => 'convidado@loja.com', 'role' => 'manager'], $owner);
        $invitation = $this->lastInvitationToken();
        $this->client->getCookieJar()->clear();

        $query = $this->googleFlow(new GoogleProfile('sub-z', 'outro@gmail.com', true, 'Z'), ['invitationToken' => $invitation]);
        self::assertSame('invitation_email_mismatch', $query['reason']);
    }
}
