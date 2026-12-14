<?php

namespace App\Shared\Notification\Service;

use App\Identity\Entity\User;
use App\Shared\Notification\Entity\Notification;
use App\Shared\Notification\Message\SendNotificationEmail;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Crée les notifications dans la langue de chaque destinataire. L'envoi par
 * email est programmé après le flush, donc seulement si l'action a bien été
 * enregistrée ; il est traité en tâche de fond (transport « async »).
 */
#[AsDoctrineListener(event: Events::postFlush)]
final class Notifier
{
    /** @var list<Notification> */
    private array $pending = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
        private readonly MessageBusInterface $bus,
    ) {
    }

    /**
     * Le titre et le message sont les clés « notification.<type>.title » et
     * « notification.<type>.message » des fichiers de traduction.
     *
     * @param iterable<User>        $recipients
     * @param array<string, scalar> $parameters
     * @param array<string, mixed>  $data
     */
    public function notify(iterable $recipients, string $type, array $parameters = [], array $data = []): void
    {
        $seen = [];
        foreach ($recipients as $user) {
            if (isset($seen[spl_object_id($user)]) || !$user->isActive()) {
                continue;
            }
            $seen[spl_object_id($user)] = true;

            $locale = $user->getLocale();
            $notification = new Notification(
                $user,
                $type,
                $this->translator->trans("notification.$type.title", $parameters, 'messages', $locale),
                $this->translator->trans("notification.$type.message", $parameters, 'messages', $locale),
                $data,
            );
            $this->entityManager->persist($notification);
            $this->pending[] = $notification;
        }
    }

    public function postFlush(): void
    {
        $pending = $this->pending;
        $this->pending = [];

        foreach ($pending as $notification) {
            if (null === $notification->getId()) {
                $this->pending[] = $notification;
                continue;
            }
            $this->bus->dispatch(new SendNotificationEmail($notification->getId()));
        }
    }
}
