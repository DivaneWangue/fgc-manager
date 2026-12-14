<?php

namespace App\Reporting\Entity;

enum ReportStatus: string
{
    /** Le PDF est en cours de génération (tâche asynchrone). */
    case Generating = 'generating';
    case Draft = 'draft';
    case Validated = 'validated';
    case Failed = 'failed';
}
