<?php

namespace App\Identity\Security;

use App\Identity\Entity\User;
use App\Shared\Exception\BusinessRuleException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Tant qu'un utilisateur a un mot de passe temporaire (ex. compte bailleur créé
 * automatiquement), il ne peut que consulter son profil, changer son mot de passe
 * ou se déconnecter.
 */
#[AsEventListener(event: KernelEvents::CONTROLLER)]
final readonly class PasswordChangeRequiredListener
{
    private const ALLOWED_ROUTES = ['api_auth_me', 'api_auth_change_password', 'api_auth_logout'];

    public function __construct(private Security $security)
    {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $user = $this->security->getUser();
        $route = $event->getRequest()->attributes->get('_route');

        if (!$event->isMainRequest() || !$user instanceof User || !$user->mustChangePassword()) {
            return;
        }

        if (\is_string($route) && str_starts_with($route, 'api_') && !\in_array($route, self::ALLOWED_ROUTES, true)) {
            throw new BusinessRuleException('auth.password_change_required', [], 403);
        }
    }
}
