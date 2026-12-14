<?php

namespace App\Reporting\Controller;

use App\Project\Entity\Project;
use App\Project\Service\ProjectMetrics;
use App\Reporting\Service\DashboardService;
use App\Shared\Http\Period;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Vue d'ensemble publique, consultable sans connexion : chiffres consolidés de
 * toute l'organisation et liste des projets en cours. Aucune donnée personnelle
 * (noms, e-mails, journal d'activité) ni élément interne (dépenses en attente).
 */
#[Route('/api/v1/public/overview', name: 'api_public_overview', methods: ['GET'])]
final class PublicOverviewController extends AbstractController
{
    public function __invoke(DashboardService $dashboard, ProjectMetrics $metrics, EntityManagerInterface $entityManager): JsonResponse
    {
        $projects = $entityManager->getRepository(Project::class)->findBy(['archived' => false], ['code' => 'ASC']);
        $projectMetrics = $metrics->forProjects($projects);

        $response = $this->json([
            'dashboard' => $dashboard->build(null, new Period(null, null), []),
            'projects' => array_map(static fn (Project $project) => [
                'id' => $project->getId(),
                'code' => $project->getCode(),
                'title' => $project->getTitle(),
                'region' => $project->getRegion(),
                'status' => $project->getStatus()->value,
                'startDate' => $project->getStartDate()->format('Y-m-d'),
                'endDate' => $project->getEndDate()->format('Y-m-d'),
                'totalBudget' => $project->getTotalBudget(),
                'donor' => $project->getDonor() ? ['id' => $project->getDonor()->getId(), 'name' => $project->getDonor()->getName()] : null,
                'metrics' => $projectMetrics[$project->getId()],
            ], $projects),
        ]);
        // Données publiques et peu changeantes : mise en cache courte côté navigateur
        $response->setPublic();
        $response->setMaxAge(60);

        return $response;
    }
}
