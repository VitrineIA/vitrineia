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
    public static function user(UserView $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'emailVerified' => $user->emailVerified,
            'hasPassword' => $user->hasPassword,
            'googleLinked' => $user->googleLinked,
            'createdAt' => JsonResponder::date($user->createdAt),
        ];
    }

    /** @return array<string, mixed> */
    public static function membership(MembershipView $membership): array
    {
        return [
            'storeId' => $membership->storeId,
            'storeName' => $membership->storeName,
            'storeSlug' => $membership->storeSlug,
            'role' => $membership->role,
            'permissions' => $membership->permissions,
        ];
    }

    /** @return array<string, mixed> */
    public static function me(MeView $me): array
    {
        return ['user' => self::user($me->user), 'stores' => array_map(self::membership(...), $me->stores)];
    }

    /** @return array<string, mixed> */
    public static function member(MemberView $member): array
    {
        return [
            'userId' => $member->userId,
            'name' => $member->name,
            'email' => $member->email,
            'role' => $member->role,
            'joinedAt' => JsonResponder::date($member->joinedAt),
        ];
    }

    /** @return array<string, mixed> */
    public static function invitation(InvitationView $invitation): array
    {
        return [
            'id' => $invitation->id,
            'email' => $invitation->email,
            'role' => $invitation->role,
            'status' => $invitation->status,
            'invitedBy' => $invitation->invitedBy,
            'expiresAt' => JsonResponder::date($invitation->expiresAt),
            'createdAt' => JsonResponder::date($invitation->createdAt),
        ];
    }

    /** @return array<string, mixed> */
    public static function preview(InvitationPreview $preview): array
    {
        return [
            'storeName' => $preview->storeName,
            'email' => $preview->email,
            'role' => $preview->role,
            'status' => $preview->status,
            'expiresAt' => JsonResponder::date($preview->expiresAt),
            'accountExists' => $preview->accountExists,
        ];
    }

    /** @return array<string, mixed> */
    public static function auditEvent(AuditEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'action' => $entry->action,
            'actorId' => $entry->actorId,
            'targetId' => $entry->targetId,
            'metadata' => (object) $entry->metadata,
            'ip' => $entry->ip,
            'userAgent' => $entry->userAgent,
            'occurredAt' => JsonResponder::date($entry->occurredAt),
        ];
    }
}
