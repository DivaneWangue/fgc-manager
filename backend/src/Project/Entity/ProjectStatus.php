<?php

namespace App\Project\Entity;

enum ProjectStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Suspended = 'suspended';

    /** Transitions autorisées (§ 4.1 : Planifié → En cours → Terminé / Suspendu). */
    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Planned => \in_array($next, [self::InProgress, self::Suspended], true),
            self::InProgress => \in_array($next, [self::Completed, self::Suspended], true),
            self::Suspended => \in_array($next, [self::InProgress, self::Completed], true),
            self::Completed => false,
        };
    }
}
