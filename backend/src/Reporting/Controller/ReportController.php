<?php

namespace App\Reporting\Controller;

use App\Identity\Entity\Role;
use App\Project\Entity\Project;
use App\Project\Security\ProjectAccess;
use App\Reporting\Dto\ReportInput;
use App\Reporting\Dto\ReportView;
use App\Reporting\Entity\Report;
use App\Reporting\Entity\ReportStatus;
use App\Reporting\Entity\ReportType;
use App\Reporting\Repository\ReportRepository;
use App\Reporting\Security\ReportVoter;
use App\Reporting\Service\CsvExporter;
use App\Reporting\Service\ReportData;
use App\Reporting\Service\ReportService;
use App\Shared\Attachment\Service\FileStorage;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use App\Shared\Http\Paginator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Rapports PDF et exports tableur (§ 4.5 et § 4.6).
 */
#[Route('/api/v1/reports', name: 'api_reports_')]
final class ReportController extends ApiController
{
    public function __construct(
        private readonly ReportRepository $reports,
        private readonly ReportService $reportService,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, ProjectAccess $access): JsonResponse
    {
        $user = $this->currentUser();
        if (Role::FieldAgent === $user->getRole()) {
            throw $this->createAccessDeniedException();
        }

        $qb = $this->reports->createQueryBuilder('r')
            ->leftJoin('r.project', 'p')->addSelect('p')
            ->orderBy('r.createdAt', 'DESC');
        if ($projectId = $request->query->getInt('projectId')) {
            $qb->andWhere('p.id = :project')->setParameter('project', $projectId);
        }
        if ($type = ReportType::tryFrom($request->query->getString('type'))) {
            $qb->andWhere('r.type = :type')->setParameter('type', $type);
        }
        if ($status = ReportStatus::tryFrom($request->query->getString('status'))) {
            $qb->andWhere('r.status = :status')->setParameter('status', $status);
        }

        match ($user->getRole()) {
            // Bailleur : rapports validés de ses projets uniquement
            Role::Donor => $access->restrict($qb->andWhere('r.status = :validated')->setParameter('validated', ReportStatus::Validated), 'p', $user),
            Role::ProjectManager => $access->restrict($qb, 'p', $user),
            Role::Accountant => $qb->andWhere('r.type != :activity')->setParameter('activity', ReportType::Activity),
            default => null,
        };

        return $this->json(Paginator::paginate($qb, $request, ReportView::from(...)));
    }

    /** Lance la génération (asynchrone) : le statut passe de « generating » à « draft ». */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(#[MapRequestPayload] ReportInput $input, ReportVoter $voter): JsonResponse
    {
        $user = $this->currentUser();
        $project = $this->reference(Project::class, $input->projectId, 'projectId');
        if (!$voter->canCreate($user, $input->type, $project)) {
            throw $this->createAccessDeniedException();
        }

        $report = $this->reportService->request(
            $input->type,
            $project,
            new \DateTimeImmutable((string) $input->periodStart),
            new \DateTimeImmutable((string) $input->periodEnd),
            $user,
            $input->title,
        );

        return $this->json(ReportView::from($report), 202);
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    #[IsGranted(ReportVoter::VIEW, 'report')]
    public function show(Report $report): JsonResponse
    {
        return $this->json(ReportView::from($report));
    }

    #[Route('/{id<\d+>}/regenerate', name: 'regenerate', methods: ['POST'])]
    #[IsGranted(ReportVoter::EDIT, 'report')]
    public function regenerate(Report $report): JsonResponse
    {
        $this->reportService->regenerate($report);

        return $this->json(ReportView::from($report), 202);
    }

    #[Route('/{id<\d+>}/validate', name: 'validate', methods: ['POST'])]
    #[IsGranted(ReportVoter::VALIDATE, 'report')]
    public function validate(Report $report): JsonResponse
    {
        $this->reportService->validate($report, $this->currentUser());

        return $this->json(ReportView::from($report));
    }

    #[Route('/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted(ReportVoter::EDIT, 'report')]
    public function delete(Report $report): JsonResponse
    {
        $this->entityManager->remove($report);
        $this->entityManager->flush();

        return $this->noContent();
    }

    /** Téléchargement du PDF ; tracé pour les bailleurs (redevabilité, § 4.6). */
    #[Route('/{id<\d+>}/download', name: 'download', methods: ['GET'])]
    #[IsGranted(ReportVoter::VIEW, 'report')]
    public function download(Report $report, FileStorage $storage): Response
    {
        $file = $report->getFile() ?? throw BusinessRuleException::conflict('report.not_ready');

        if (Role::Donor === $this->currentUser()->getRole()) {
            $this->auditLogger->log('report.downloaded_by_donor', $report);
            $this->entityManager->flush();
        }

        $stream = $storage->readStream($file->getStorageKey());
        $response = new StreamedResponse(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        });
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', \sprintf('attachment; filename="%s"', $file->getFileName()));

        return $response;
    }

    /** Version tableur du rapport (lignes budgétaires et dépenses validées). */
    #[Route('/{id<\d+>}/export', name: 'export', methods: ['GET'])]
    #[IsGranted(ReportVoter::VIEW, 'report')]
    public function export(Report $report, ReportData $reportData): Response
    {
        if (ReportType::Activity === $report->getType()) {
            throw new BusinessRuleException('report.export_financial_only');
        }

        $rows = [];
        foreach ($reportData->collect($report)['projects'] as $section) {
            $project = $section['project'];
            foreach ($section['budget']['lines'] as $line) {
                $rows[] = [$project->getCode(), 'budget', $line['category'], null, $line['planned'], $line['realized'], $line['variance']];
            }
            foreach ($section['expenses'] as $expense) {
                $rows[] = [$project->getCode(), 'expense', $expense->getBudgetLine()->getCategory(), $expense->getDate()->format('Y-m-d').' '.$expense->getLabel(), null, $expense->getAmount(), null];
            }
            foreach ($section['revenues'] as $revenue) {
                $rows[] = [$project->getCode(), 'revenue', $revenue->getType()->value, $revenue->getDate()->format('Y-m-d').' '.$revenue->getSource(), null, $revenue->getAmount(), null];
            }
        }

        return CsvExporter::response(
            \sprintf('rapport-%d.csv', $report->getId()),
            ['project', 'kind', 'category', 'detail', 'planned', 'amount', 'variance'],
            $rows,
        );
    }
}
