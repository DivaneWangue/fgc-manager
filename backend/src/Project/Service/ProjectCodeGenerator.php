<?php

namespace App\Project\Service;

use App\Project\Repository\ProjectRepository;
use Doctrine\DBAL\Connection;

/**
 * Génère le code projet : FGC-<année>-<numéro sur 3 chiffres> (§ 4.1).
 */
final readonly class ProjectCodeGenerator
{
    public function __construct(
        private ProjectRepository $projects,
        private Connection $connection,
    ) {
    }

    public function next(?\DateTimeImmutable $date = null): string
    {
        $year = (int) ($date ?? new \DateTimeImmutable())->format('Y');

        // Verrou PostgreSQL pour éviter que deux créations simultanées obtiennent le même numéro
        if ($this->connection->isTransactionActive()) {
            $this->connection->executeStatement('SELECT pg_advisory_xact_lock(?)', [crc32('project_code_'.$year)]);
        }

        return \sprintf('FGC-%d-%03d', $year, $this->projects->lastSequenceForYear($year) + 1);
    }
}
