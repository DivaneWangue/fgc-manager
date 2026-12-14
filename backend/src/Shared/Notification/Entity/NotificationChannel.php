<?php

namespace App\Shared\Notification\Entity;

enum NotificationChannel: string
{
    case Email = 'email';
    /** Phase 5 : passerelle à choisir (§ 8). */
    case Sms = 'sms';
    /** Phase 5 : WhatsApp Business (§ 8). */
    case Whatsapp = 'whatsapp';
}
