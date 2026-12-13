<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

use Modules\IAM\Application\Port\StoreDirectory;
use Modules\IAM\Application\View\MembershipView;
use Modules\IAM\Application\View\MeView;
use Modules\IAM\Application\View\UserView;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\QueryHandler;

final readonly class GetMeHandler implements QueryHandler
{
    public function __construct(
        private UserRepository $users,
        private TeamRepository $teams,
        private StoreDirectory $stores,
    ) {
    }

    public function handle(GetMe $query): MeView
    {
        $user = $this->users->findById(UserId::fromString($query->userId)) ?? throw IamException::userNotFound();
        $memberships = $this->teams->membershipsOf($user->id);
        $stores = $this->stores->findMany(array_map(static fn (array $membership) => $membership['storeId'], $memberships));

        $views = [];
        foreach ($memberships as $membership) {
            $store = $stores[$membership['storeId']->value] ?? null;
            if (null === $store) {
                continue;
            }
            $views[] = MembershipView::of($store->id, $store->name, $store->slug, $membership['role']);
        }
        usort($views, static fn (MembershipView $first, MembershipView $second) => strcasecmp($first->storeName, $second->storeName));

        return new MeView(UserView::from($user), $views);
    }
}
