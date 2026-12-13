<?php

declare(strict_types=1);

namespace Modules\Store\Application\View;

use Modules\Store\Domain\Store;

final readonly class StoreView
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function from(Store $store): self
    {
        return new self($store->id->value, $store->name, $store->slug, $store->createdAt);
    }
}
