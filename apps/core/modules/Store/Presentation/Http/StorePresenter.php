<?php

declare(strict_types=1);

namespace Modules\Store\Presentation\Http;

use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Store\Application\View\StoreView;

final class StorePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function present(StoreView $store): array
    {
        return [
            'id' => $store->id,
            'name' => $store->name,
            'slug' => $store->slug,
            'createdAt' => JsonResponder::date($store->createdAt),
        ];
    }
}
