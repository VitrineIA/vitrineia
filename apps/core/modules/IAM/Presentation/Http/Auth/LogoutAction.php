<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Auth;

use Modules\IAM\Application\Command\Logout;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\IAM\Presentation\Http\AuthCookie;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class LogoutAction
{
    public function __construct(private CommandBus $commands, private AuthCookie $cookie, private Security $security)
    {
    }

    #[Route('/api/auth/logout', name: 'auth_logout', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $this->cookie->assertTrustedOrigin($request);
        $user = $this->security->getUser();
        $allDevices = true === (JsonBody::from($request)['allDevices'] ?? false) && $user instanceof SecurityUser;

        $this->commands->dispatch(new Logout(
            $this->cookie->read($request),
            $user instanceof SecurityUser ? $user->id->value : null,
            $allDevices,
        ));

        $response = JsonResponder::noContent();
        $this->cookie->clear($response);

        return $response;
    }
}
