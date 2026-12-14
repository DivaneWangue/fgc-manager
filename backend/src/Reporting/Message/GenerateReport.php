<?php

namespace App\Reporting\Message;

/**
 * Génération asynchrone du PDF d'un rapport (§ 6.1 : file d'attente).
 */
final readonly class GenerateReport
{
    public function __construct(public int $reportId)
    {
    }
}
