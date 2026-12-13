<?php

declare(strict_types=1);

namespace Tests\Functional\IAM;

use Tests\Functional\ApiTestCase;

final class TeamTest extends ApiTestCase
{
    private string $owner;
    private string $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->register('dona@loja.com', 'Dona da Loja');
        $this->owner = $this->login('dona@loja.com');
        $this->store = $this->createStore($this->owner, 'Café São João');
    }

    public function test_store_creation_makes_creator_owner(): void
    {
        $me = $this->api('GET', '/api/me', null, $this->owner);

        self::assertCount(1, $me['stores']);
        self::assertSame('owner', $me['stores'][0]['role']);
        self::assertSame('cafe-sao-joao', $me['stores'][0]['storeSlug']);
        self::assertContains('audit.view', $me['stores'][0]['permissions']);

        $store = $this->api('GET', "/api/stores/{$this->store}", null, $this->owner);
        self::assertSame('Café São João', $store['data']['name']);
    }

    public function test_unverified_user_cannot_create_store(): void
    {
        $this->register('nova@loja.com', verified: false);
        $token = $this->login('nova@loja.com');

        $this->assertError(403, 'email_not_verified', $this->api('POST', '/api/stores', ['name' => 'Loja'], $token));
    }

    public function test_slug_is_unique(): void
    {
        $other = $this->createStore($this->owner, 'Café São João');

        $json = $this->api('GET', "/api/stores/{$other}", null, $this->owner);
        self::assertSame('cafe-sao-joao-2', $json['data']['slug']);
    }

    public function test_cross_tenant_access_is_not_found(): void
    {
        $this->register('outra@loja.com');
        $stranger = $this->login('outra@loja.com');

        foreach ([
            ['GET', "/api/stores/{$this->store}"],
            ['GET', "/api/stores/{$this->store}/members"],
            ['GET', "/api/stores/{$this->store}/invitations"],
            ['GET', "/api/stores/{$this->store}/audit-events"],
            ['POST', "/api/stores/{$this->store}/invitations"],
        ] as [$method, $uri]) {
            $this->assertError(404, 'not_found', $this->api($method, $uri, ['email' => 'x@y.com', 'role' => 'manager'], $stranger));
        }
        $this->assertError(404, 'not_found', $this->api('GET', '/api/stores/nao-e-uuid', null, $this->owner));
        $this->assertError(401, 'unauthenticated', $this->api('GET', "/api/stores/{$this->store}"));
    }

    public function test_invitation_flow_for_existing_account(): void
    {
        $this->register('gerente@loja.com', 'Gerente');
        $json = $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'Gerente@Loja.com', 'role' => 'manager'], $this->owner);
        $this->assertStatus(201);
        self::assertSame('pending', $json['data']['status']);
        $token = $this->lastInvitationToken();

        $preview = $this->api('GET', "/api/invitations/{$token}");
        $this->assertStatus(200);
        self::assertSame('Café São João', $preview['data']['storeName']);
        self::assertTrue($preview['data']['accountExists']);

        $this->assertError(409, 'invitation_pending', $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'gerente@loja.com', 'role' => 'manager'], $this->owner));

        $manager = $this->login('gerente@loja.com');
        $accepted = $this->api('POST', "/api/invitations/{$token}/accept", null, $manager);
        $this->assertStatus(200);
        self::assertSame('manager', $accepted['data']['role']);
        self::assertNotContains('audit.view', $accepted['data']['permissions']);

        $members = $this->api('GET', "/api/stores/{$this->store}/members", null, $manager);
        self::assertCount(2, $members['data']);
    }

    public function test_invitation_requires_matching_email(): void
    {
        $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'gerente@loja.com', 'role' => 'manager'], $this->owner);
        $token = $this->lastInvitationToken();
        $this->register('intruso@loja.com');

        $this->assertError(403, 'invitation_email_mismatch', $this->api('POST', "/api/invitations/{$token}/accept", null, $this->login('intruso@loja.com')));
    }

    public function test_invitation_signup_with_token(): void
    {
        $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'novo@loja.com', 'role' => 'manager'], $this->owner);
        $token = $this->lastInvitationToken();

        self::assertFalse($this->api('GET', "/api/invitations/{$token}")['data']['accountExists']);
        $this->register('novo@loja.com', verified: false, invitationToken: $token);
        $this->api('POST', "/api/invitations/{$token}/accept", null, $this->login('novo@loja.com'));
        $this->assertStatus(200);
    }

    public function test_expired_and_revoked_invitations(): void
    {
        $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'a@loja.com', 'role' => 'manager'], $this->owner);
        $expiring = $this->lastInvitationToken();
        $revoked = $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'b@loja.com', 'role' => 'manager'], $this->owner);
        $revokedToken = $this->lastInvitationToken();

        $this->api('DELETE', "/api/stores/{$this->store}/invitations/{$revoked['data']['id']}", null, $this->owner);
        $this->assertStatus(204);
        $this->register('b@loja.com');
        $this->assertError(410, 'invitation_not_pending', $this->api('POST', "/api/invitations/{$revokedToken}/accept", null, $this->login('b@loja.com')));

        $this->register('a@loja.com');
        $inviteeToken = $this->login('a@loja.com');
        $this->clock()->advance('+8 days');
        $this->assertError(410, 'invitation_expired', $this->api('POST', "/api/invitations/{$expiring}/accept", null, $inviteeToken));
    }

    public function test_resend_invitation_invalidates_old_token(): void
    {
        $json = $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'a@loja.com', 'role' => 'manager'], $this->owner);
        $old = $this->lastInvitationToken();
        $this->api('POST', "/api/stores/{$this->store}/invitations/{$json['data']['id']}/resend", null, $this->owner);
        $this->assertStatus(200);
        $new = $this->lastInvitationToken();

        self::assertNotSame($old, $new);
        $this->assertError(404, 'not_found', $this->api('GET', "/api/invitations/{$old}"));
        $this->api('GET', "/api/invitations/{$new}");
        $this->assertStatus(200);
    }

    public function test_manager_permissions(): void
    {
        $manager = $this->addMember($this->store, $this->owner, 'gerente@loja.com', 'manager');

        // Pode convidar Manager, não Owner
        $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'm2@loja.com', 'role' => 'manager'], $manager);
        $this->assertStatus(201);
        $this->assertError(403, 'forbidden', $this->api('POST', "/api/stores/{$this->store}/invitations", ['email' => 'o2@loja.com', 'role' => 'owner'], $manager));

        // Não muda papéis nem vê auditoria
        $ownerId = $this->api('GET', '/api/me', null, $this->owner)['user']['id'];
        $this->assertError(403, 'forbidden', $this->api('PATCH', "/api/stores/{$this->store}/members/{$ownerId}", ['role' => 'manager'], $manager));
        $this->assertError(403, 'forbidden', $this->api('GET', "/api/stores/{$this->store}/audit-events", null, $manager));

        // Não remove Owner
        $this->assertError(403, 'forbidden', $this->api('DELETE', "/api/stores/{$this->store}/members/{$ownerId}", null, $manager));
    }

    public function test_role_change_and_last_owner_protection(): void
    {
        $this->addMember($this->store, $this->owner, 'gerente@loja.com', 'manager');
        $members = $this->api('GET', "/api/stores/{$this->store}/members", null, $this->owner)['data'];
        $ids = array_column($members, 'userId', 'email');
        $ownerId = $ids['dona@loja.com'];
        $managerId = $ids['gerente@loja.com'];

        $this->assertError(409, 'last_owner', $this->api('PATCH', "/api/stores/{$this->store}/members/{$ownerId}", ['role' => 'manager'], $this->owner));
        $this->assertError(409, 'last_owner', $this->api('POST', "/api/stores/{$this->store}/leave", null, $this->owner));

        $json = $this->api('PATCH', "/api/stores/{$this->store}/members/{$managerId}", ['role' => 'owner'], $this->owner);
        $this->assertStatus(200);
        self::assertSame('owner', $json['data']['role']);

        $this->api('POST', "/api/stores/{$this->store}/leave", null, $this->owner);
        $this->assertStatus(204);
        $this->assertError(404, 'not_found', $this->api('GET', "/api/stores/{$this->store}", null, $this->owner));
    }

    public function test_removed_member_loses_access_immediately(): void
    {
        $manager = $this->addMember($this->store, $this->owner, 'gerente@loja.com', 'manager');
        $managerId = $this->api('GET', '/api/me', null, $manager)['user']['id'];

        $this->api('DELETE', "/api/stores/{$this->store}/members/{$managerId}", null, $this->owner);
        $this->assertStatus(204);

        // Mesmo access token ainda válido: a membership é verificada a cada requisição
        $this->assertError(404, 'not_found', $this->api('GET', "/api/stores/{$this->store}", null, $manager));
    }

    public function test_audit_trail(): void
    {
        $this->addMember($this->store, $this->owner, 'gerente@loja.com', 'manager');

        $json = $this->api('GET', "/api/stores/{$this->store}/audit-events?perPage=50", null, $this->owner);
        $this->assertStatus(200);
        $actions = array_column($json['data'], 'action');
        self::assertContains('store.created', $actions);
        self::assertContains('member.invited', $actions);
        self::assertContains('member.invitation_accepted', $actions);
        self::assertSame(\count($json['data']), $json['meta']['total']);
    }
}
