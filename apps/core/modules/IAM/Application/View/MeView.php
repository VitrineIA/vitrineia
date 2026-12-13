<?php

declare(strict_types=1);

namespace Modules\IAM\Application\View;

final readonly class MeView
{
    /**
     * @param list<MembershipView> $stores
     */
    public function __construct(
        public UserView $user,
        public array $stores,
    ) {
    }
}
