<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http;

use Modules\IAM\Application\Port\AuditEntry;
use Modules\IAM\Application\View\InvitationPreview;
use Modules\IAM\Application\View\InvitationView;
use Modules\IAM\Application\View\MembershipView;
use Modules\IAM\Application\View\MemberView;
use Modules\IAM\Application\View\MeView;
use Modules\IAM\Application\View\UserView;
use Modules\Shared\Presentation\Http\JsonResponder;

final class IamPresenter
{
    /** @return array<string, mixed> */
    public static function user(UserView $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'emailVerified' => $u->emailVerified,
            'hasPassword' => $u->hasPassword,
            'googleLinked' => $u->googleLinked,
            'createdAt' => JsonResponder::date($u->createdAt),
        ];
    }

    /** @return array<string, mixed> */
    public static function membership(MembershipView $m): array
    {
        return [
            'storeId' => $m->storeId,
            'storeName' => $m->storeName,
            'storeSlug' => $m->storeSlug,
            'role' => $m->role,
            'permissions' => $m->permissions,
        ];
    }

    /** @return array<string, mixed> */
    public static function me(MeView $me): array
    {
        return ['user' => self::user($me->user), 'stores' => array_map(self::membership(...), $me->stores)];
    }

    /** @return array<string, mixed> */
    public static function member(MemberView $m): array
    {
        return [
            'userId' => $m->userId,
            'name' => $m->name,
            'email' => $m->email,
            'role' => $m->role,
            'joinedAt' => JsonResponder::date($m->joinedAt),
        ];
    }

    /** @return array<string, mixed> */
    public static function invitation(InvitationView $i): array
    {
        return [
            'id' => $i->id,
            'email' => $i->email,
            'role' => $i->role,
            'status' => $i->status,
            'invitedBy' => $i->invitedBy,
            'expiresAt' => JsonResponder::date($i->expiresAt),
            'createdAt' => JsonResponder::date($i->createdAt),
        ];
    }

    /** @return array<string, mixed> */
    public static function preview(InvitationPreview $p): array
    {
        return [
            'storeName' => $p->storeName,
            'email' => $p->email,
            'role' => $p->role,
            'status' => $p->status,
            'expiresAt' => JsonResponder::date($p->expiresAt),
            'accountExists' => $p->accountExists,
        ];
    }

    /** @return array<string, mixed> */
    public static function auditEvent(AuditEntry $e): array
    {
        return [
            'id' => $e->id,
            'action' => $e->action,
            'actorId' => $e->actorId,
            'targetId' => $e->targetId,
            'metadata' => (object) $e->metadata,
            'ip' => $e->ip,
            'userAgent' => $e->userAgent,
            'occurredAt' => JsonResponder::date($e->occurredAt),
        ];
    }
}
