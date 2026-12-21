<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\AuthorizationStates;
use Modules\Integration\Application\Port\EcommercePlatform;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Domain\StoreId;

final readonly class StartAuthorizationHandler implements CommandHandler
{
    public function __construct(private AuthorizationStates $states, private EcommercePlatform $platform)
    {
    }

    /** @return string page where the merchant authorizes the app */
    public function handle(StartAuthorization $command): string
    {
        return $this->platform->authorizationUrl($this->states->start(StoreId::fromString($command->storeId), $command->userId));
    }
}
