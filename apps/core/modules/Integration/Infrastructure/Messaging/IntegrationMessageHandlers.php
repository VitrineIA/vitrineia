<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Messaging;

use Modules\Integration\Application\Command\EraseCustomer;
use Modules\Integration\Application\Command\EraseStore;
use Modules\Integration\Application\Command\ProcessNotification;
use Modules\Integration\Application\Command\ReconcileStores;
use Modules\Integration\Application\Command\RegisterDataRequest;
use Modules\Integration\Application\Command\RunImportStep;
use Modules\Integration\Application\Command\SynchronizeStore;
use Modules\Integration\Application\Port\PlatformFailure;
use Modules\Integration\Application\Port\PlatformFailureKind;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Integration\Infrastructure\Messaging\Message\CustomerErasureMessage;
use Modules\Integration\Infrastructure\Messaging\Message\DataRequestMessage;
use Modules\Integration\Infrastructure\Messaging\Message\ImportStepMessage;
use Modules\Integration\Infrastructure\Messaging\Message\NotificationMessage;
use Modules\Integration\Infrastructure\Messaging\Message\ReconcileStoresMessage;
use Modules\Integration\Infrastructure\Messaging\Message\StoreErasureMessage;
use Modules\Integration\Infrastructure\Messaging\Message\SynchronizeStoreMessage;
use Modules\Shared\Application\CommandBus;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;

/** Translates queued messages into use cases. */
final readonly class IntegrationMessageHandlers
{
    private const string BUS = 'messenger.bus.default';

    public function __construct(private CommandBus $commands)
    {
    }

    #[AsMessageHandler(bus: self::BUS)]
    public function importStep(ImportStepMessage $message): void
    {
        $this->commands->dispatch(new RunImportStep($message->runId, $message->step));
    }

    #[AsMessageHandler(bus: self::BUS)]
    public function synchronize(SynchronizeStoreMessage $message): void
    {
        try {
            $this->commands->dispatch(new SynchronizeStore($message->storeId));
        } catch (IntegrationException) {
            // Disconnected after the message was queued: nothing left to synchronize.
        }
    }

    #[AsMessageHandler(bus: self::BUS)]
    public function notification(NotificationMessage $message): void
    {
        try {
            $this->commands->dispatch(new ProcessNotification($message->event, $message->externalStoreId, $message->resourceId));
        } catch (PlatformFailure $failure) {
            if (PlatformFailureKind::RateLimited === $failure->kind) {
                // Waiting for the limit is not a failure: it does not use up the retries.
                throw new RecoverableMessageHandlingException('Rate limited by the platform.', previous: $failure, retryDelay: max(1000, $failure->retryAfterMilliseconds));
            }

            throw $failure;
        }
    }

    #[AsMessageHandler(bus: self::BUS)]
    public function eraseStore(StoreErasureMessage $message): void
    {
        $this->commands->dispatch(new EraseStore($message->externalStoreId));
    }

    #[AsMessageHandler(bus: self::BUS)]
    public function eraseCustomer(CustomerErasureMessage $message): void
    {
        $this->commands->dispatch(new EraseCustomer($message->externalStoreId, $message->customerId, $message->orderIds));
    }

    #[AsMessageHandler(bus: self::BUS)]
    public function dataRequest(DataRequestMessage $message): void
    {
        $this->commands->dispatch(new RegisterDataRequest($message->externalStoreId, $message->externalRequestId, $message->customerId));
    }

    #[AsMessageHandler(bus: self::BUS)]
    public function reconcile(ReconcileStoresMessage $message): void
    {
        $this->commands->dispatch(new ReconcileStores());
    }
}
