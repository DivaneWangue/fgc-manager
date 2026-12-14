<?php

namespace App\Shared\Notification\Message;

/**
 * Envoi asynchrone d'une notification par email.
 */
final readonly class SendNotificationEmail
{
    public function __construct(public int $notificationId)
    {
    }
}
