<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Security;

use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\ValueObject\Permission;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Tenancy\TenantContext;
use Modules\Shared\Presentation\Http\ApiException;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Para toda rota com `{storeId}`: exige membership ativa (senão 404, sem revelar que a loja existe),
 * resolve o TenantContext e verifica o `#[RequiresPermission]` da action.
 * A membership é consultada no banco a cada requisição: perder o acesso é imediato.
 */
#[AsEventListener(event: KernelEvents::CONTROLLER, priority: 0)]
final readonly class StoreAccessListener
{
    public function __construct(
        private Security $security,
        private TeamRepository $teams,
        private TenantContext $tenant,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        $raw = $request->attributes->get('storeId');
        if (!\is_string($raw)) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof SecurityUser) {
            throw ApiException::unauthenticated();
        }
        if (!Identity::isValid($raw)) {
            throw ApiException::notFound('Loja não encontrada.');
        }

        $storeId = StoreId::fromString($raw);
        $role = $this->teams->roleOf($storeId, $user->id) ?? throw ApiException::notFound('Loja não encontrada.');
        $this->tenant->set($storeId);

        foreach ($event->getAttributes(RequiresPermission::class) as $requirement) {
            $permission = Permission::tryFrom($requirement->permission)
                ?? throw new \LogicException("Unknown permission {$requirement->permission}");
            if (!$role->can($permission)) {
                throw ApiException::forbidden();
            }
        }
    }
}
