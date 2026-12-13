<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

use Modules\IAM\Application\View\MemberView;
use Modules\IAM\Domain\Member;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\StoreId;

final readonly class ListMembersHandler implements QueryHandler
{
    public function __construct(
        private TeamRepository $teams,
        private UserRepository $users,
    ) {
    }

    /** @return list<MemberView> */
    public function handle(ListMembers $query): array
    {
        $team = $this->teams->findByStore(StoreId::fromString($query->storeId));
        if (null === $team) {
            return [];
        }
        $members = $team->members();
        $users = $this->users->findManyByIds(array_map(static fn (Member $member) => $member->userId, $members));

        $views = [];
        foreach ($members as $member) {
            $user = $users[$member->userId->value] ?? null;
            if (null !== $user) {
                $views[] = new MemberView($user->id->value, $user->name, $user->email->value, $member->role->value, $member->joinedAt);
            }
        }
        usort($views, static fn (MemberView $first, MemberView $second) => [$first->role, $first->joinedAt] <=> [$second->role, $second->joinedAt]);

        return $views;
    }
}
