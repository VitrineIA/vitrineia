<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\ValueObject;

/**
 * Permissões granulares. O código verifica permissões, nunca nomes de papéis.
 */
enum Permission: string
{
    case StoreView = 'store.view';
    case StoreUpdate = 'store.update';
    case StoreDelete = 'store.delete';
    case MemberView = 'member.view';
    case MemberInviteManager = 'member.invite.manager';
    case MemberInviteOwner = 'member.invite.owner';
    case MemberRoleChange = 'member.role.change';
    case MemberRemoveManager = 'member.remove.manager';
    case MemberRemoveOwner = 'member.remove.owner';
    case BillingManage = 'billing.manage';
    case AuditView = 'audit.view';
    case IntegrationManage = 'integration.manage';
    case CampaignView = 'campaign.view';
    case CampaignExecute = 'campaign.execute';
    case AnalysisView = 'analysis.view';
    case ClubManage = 'club.manage';
}
