<?php

namespace App\Activity\Entity;

enum ActivityStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** Une activité clôturée ne bloque plus le passage du projet à « Terminé ». */
    public function isClosed(): bool
    {
        return \in_array($this, [self::Completed, self::Cancelled], true);
    }
}
