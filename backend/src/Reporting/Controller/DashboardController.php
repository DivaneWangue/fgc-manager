<?php

namespace App\Reporting\Controller;

use App\Reporting\Service\DashboardService;
use App\Shared\Http\ApiController;
use App\Shared\Http\Period;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tableau de bord général ou par projet, limité au périmètre de l'utilisateur.
 * Filtres : ?from, ?to, ?projectId, ?region, ?donorId, ?axisId.
 */
#[Route('/api/v1/dashboard', name: 'api_dashboard')]
final class DashboardController extends ApiController
{
    #[Route('', name: '', methods: ['GET'])]
    public function __invoke(Request $request, DashboardService $dashboard): JsonResponse
    {
        $query = $request->query;

        return $this->json($dashboard->build($this->currentUser(), Period::fromRequest($request), [
            'projectId' => $query->getInt('projectId') ?: null,
            'region' => $query->getString('region') ?: null,
            'donorId' => $query->getInt('donorId') ?: null,
            'axisId' => $query->getInt('axisId') ?: null,
        ]));
    }
}
