<?php

namespace App\Shared\Audit\Controller;

use App\Identity\Dto\UserView;
use App\Shared\Audit\Entity\AuditLog;
use App\Shared\Audit\Repository\AuditLogRepository;
use App\Shared\Http\ApiController;
use App\Shared\Http\Paginator;
use App\Shared\Http\Period;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Consultation du journal d'audit : Administrateur uniquement.
 */
#[Route('/api/v1/audit-logs', name: 'api_audit_')]
#[IsGranted('ROLE_ADMIN')]
final class AuditLogController extends ApiController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, AuditLogRepository $logs): JsonResponse
    {
        $period = Period::fromRequest($request);
        $query = $request->query;

        return $this->json(Paginator::paginate(
            $logs->searchQuery(
                $query->getString('action') ?: null,
                $query->getString('entityType') ?: null,
                $query->getInt('entityId') ?: null,
                $query->getInt('userId') ?: null,
                $period->from,
                $period->to,
            ),
            $request,
            static fn (AuditLog $log) => [
                'id' => $log->getId(),
                'action' => $log->getAction(),
                'entityType' => $log->getEntityType(),
                'entityId' => $log->getEntityId(),
                'user' => UserView::summary($log->getUser()),
                'before' => $log->getBefore(),
                'after' => $log->getAfter(),
                'ipAddress' => $log->getIpAddress(),
                'createdAt' => $log->getCreatedAt()->format(\DATE_ATOM),
            ],
        ));
    }
}
