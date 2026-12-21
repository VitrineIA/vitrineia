<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Infrastructure\Messaging\Message\CustomerErasureMessage;
use Modules\Integration\Infrastructure\Messaging\Message\DataRequestMessage;
use Modules\Integration\Infrastructure\Messaging\Message\NotificationMessage;
use Modules\Integration\Infrastructure\Messaging\Message\StoreErasureMessage;
use Modules\Integration\Infrastructure\Services\NuvemshopSignature;
use Modules\Shared\Presentation\Http\ApiException;
use Modules\Shared\Presentation\Http\JsonBody;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Notices from Nuvemshop, which waits at most 3 seconds: check the signature, queue the work and answer.
 * Privacy notices do not name their event in the body, so each one has its own address, set in the partner panel.
 */
#[AsController]
final readonly class NuvemshopWebhookAction
{
    public function __construct(private MessageBusInterface $bus, private NuvemshopSignature $signature)
    {
    }

    #[Route('/api/webhooks/nuvemshop', name: 'webhook_nuvemshop', methods: ['POST'])]
    public function notification(Request $request): Response
    {
        $payload = $this->verified($request);
        $event = $payload['event'] ?? null;
        if (!\is_string($event)) {
            throw self::malformed();
        }
        $this->bus->dispatch(new NotificationMessage($event, self::identifier($payload, 'store_id'), isset($payload['id']) ? self::identifier($payload, 'id') : null));

        return new Response();
    }

    #[Route('/api/webhooks/nuvemshop/store-redact', name: 'webhook_nuvemshop_store_redact', methods: ['POST'])]
    public function storeRedact(Request $request): Response
    {
        $this->bus->dispatch(new StoreErasureMessage(self::identifier($this->verified($request), 'store_id')));

        return new Response();
    }

    #[Route('/api/webhooks/nuvemshop/customers-redact', name: 'webhook_nuvemshop_customers_redact', methods: ['POST'])]
    public function customersRedact(Request $request): Response
    {
        $payload = $this->verified($request);
        $orders = \is_array($payload['orders_to_redact'] ?? null) ? $payload['orders_to_redact'] : [];
        $this->bus->dispatch(new CustomerErasureMessage(
            self::identifier($payload, 'store_id'),
            self::identifier($payload['customer'] ?? null, 'id'),
            array_values(array_map(strval(...), array_filter($orders, is_scalar(...)))),
        ));

        return new Response();
    }

    #[Route('/api/webhooks/nuvemshop/customers-data-request', name: 'webhook_nuvemshop_customers_data_request', methods: ['POST'])]
    public function customersDataRequest(Request $request): Response
    {
        $payload = $this->verified($request);
        $this->bus->dispatch(new DataRequestMessage(
            self::identifier($payload, 'store_id'),
            self::identifier($payload['data_request'] ?? null, 'id'),
            self::identifier($payload['customer'] ?? null, 'id'),
        ));

        return new Response();
    }

    /** @return array<string, mixed> */
    private function verified(Request $request): array
    {
        if (!$this->signature->matches($request->getContent(), $request->headers->get(NuvemshopSignature::HEADER))) {
            throw ApiException::unauthenticated('Assinatura inválida.');
        }

        return JsonBody::from($request);
    }

    private static function identifier(mixed $payload, string $key): string
    {
        $identifier = \is_array($payload) ? $payload[$key] ?? null : null;
        if ((!\is_int($identifier) && !\is_string($identifier)) || 1 !== preg_match('/^[\w-]{1,64}$/', (string) $identifier)) {
            throw self::malformed();
        }

        return (string) $identifier;
    }

    private static function malformed(): ApiException
    {
        return new ApiException('bad_request', 'Aviso fora do formato esperado.', 400);
    }
}
