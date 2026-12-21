<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Messaging;

use Modules\Integration\Application\Port\IntegrationQueue;
use Modules\Integration\Domain\ValueObject\ImportRunId;
use Modules\Integration\Infrastructure\Messaging\Message\ImportStepMessage;
use Modules\Integration\Infrastructure\Messaging\Message\SynchronizeStoreMessage;
use Modules\Shared\Domain\StoreId;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

final readonly class MessengerIntegrationQueue implements IntegrationQueue
{
    public function __construct(private MessageBusInterface $bus)
    {
    }

    public function importStep(ImportRunId $runId, int $step, int $delayMilliseconds = 0): void
    {
        $this->bus->dispatch(
            new ImportStepMessage($runId->value, $step),
            $delayMilliseconds > 0 ? [new DelayStamp($delayMilliseconds)] : [],
        );
    }

    public function synchronize(StoreId $storeId): void
    {
        $this->bus->dispatch(new SynchronizeStoreMessage($storeId->value));
    }
}
