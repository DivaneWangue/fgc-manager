<?php

namespace App\Shared\Notification\Message;

use App\Shared\Notification\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final readonly class SendNotificationEmailHandler
{
    public function __construct(
        private NotificationRepository $notifications,
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(SendNotificationEmail $message): void
    {
        $notification = $this->notifications->find($message->notificationId);
        if (null === $notification || !$notification->getUser()->isActive()) {
            return;
        }

        try {
            $this->mailer->send((new Email())
                ->to($notification->getUser()->getEmail())
                ->subject($notification->getTitle())
                ->text($notification->getMessage()));
            $notification->markSent();
        } catch (TransportExceptionInterface $exception) {
            $notification->markFailed();
            $this->logger->error('Notification email failed', ['id' => $notification->getId(), 'exception' => $exception]);
        }

        $this->entityManager->flush();
    }
}
