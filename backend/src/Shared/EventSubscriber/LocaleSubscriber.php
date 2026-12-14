<?php

namespace App\Shared\EventSubscriber;

use App\Identity\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * Langue de la réponse : celle choisie par l'utilisateur connecté (§ 5),
 * sinon l'en-tête Accept-Language, sinon le français.
 * S'exécute après le pare-feu (priorité 8), qui authentifie l'utilisateur.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
final readonly class LocaleSubscriber
{
    public function __construct(
        private Security $security,
        private LocaleSwitcher $localeSwitcher,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $user = $this->security->getUser();
        $locale = $user instanceof User
            ? $user->getLocale()
            : ($request->getPreferredLanguage(['fr', 'en']) ?? 'fr');

        $request->setLocale($locale);
        $this->localeSwitcher->setLocale($locale);
    }
}
