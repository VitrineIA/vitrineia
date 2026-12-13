<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence\Doctrine\Type;

use Modules\Shared\Domain\StoreId;

/** @extends IdentityType<StoreId> */
final class StoreIdType extends IdentityType
{
    public const string NAME = 'store_id';

    protected function identityClass(): string
    {
        return StoreId::class;
    }
}
