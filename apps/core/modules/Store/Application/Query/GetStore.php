<?php

declare(strict_types=1);

namespace Modules\Store\Application\Query;

final readonly class GetStore
{
    public function __construct(public string $storeId)
    {
    }
}
