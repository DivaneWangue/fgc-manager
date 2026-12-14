<?php

namespace App\Shared\Health;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Sonde de disponibilité (§ 5 : objectif 99 %) : vérifie que la base répond.
 */
final readonly class HealthController
{
    public function __construct(private Connection $connection)
    {
    }

    #[Route('/api/v1/health', name: 'api_health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
            $database = 'ok';
        } catch (\Throwable) {
            $database = 'unavailable';
        }

        return new JsonResponse(['status' => 'ok' === $database ? 'ok' : 'degraded', 'database' => $database], 'ok' === $database ? 200 : 503);
    }
}
