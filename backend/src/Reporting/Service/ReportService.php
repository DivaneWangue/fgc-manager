<?php

namespace App\Reporting\Service;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Entity\Project;
use App\Reporting\Entity\Report;
use App\Reporting\Entity\ReportStatus;
use App\Reporting\Entity\ReportType;
use App\Reporting\Message\GenerateReport;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Notification\Service\Notifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class ReportService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $bus,
        private AuditLogger $auditLogger,
        private Notifier $notifier,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Crée le rapport et lance la génération du PDF en tâche de fond.
     */
    public function request(ReportType $type, ?Project $project, \DateTimeImmutable $from, \DateTimeImmutable $to, User $user, ?string $title = null): Report
    {
        if ($to < $from) {
            throw new BusinessRuleException('error.invalid_period');
        }
        if (ReportType::Consolidated === $type && null !== $project) {
            throw new BusinessRuleException('report.consolidated_without_project');
        }
        if (ReportType::Consolidated !== $type && null === $project) {
            throw new BusinessRuleException('report.project_required');
        }

        $title ??= $this->translator->trans('report.default_title.'.$type->value, [
            '%project%' => $project?->getCode() ?? '',
            '%from%' => $from->format('d/m/Y'),
            '%to%' => $to->format('d/m/Y'),
        ], 'messages', $user->getLocale());

        $report = new Report($title, $type, $project, $from, $to, $user);
        $this->entityManager->persist($report);
        $this->entityManager->flush();

        $this->bus->dispatch(new GenerateReport((int) $report->getId()));

        return $report;
    }

    /** Régénère un brouillon (ex. après correction des données). */
    public function regenerate(Report $report): void
    {
        if (ReportStatus::Validated === $report->getStatus()) {
            throw BusinessRuleException::conflict('report.already_validated');
        }
        $report->restartGeneration();
        $this->entityManager->flush();
        $this->bus->dispatch(new GenerateReport((int) $report->getId()));
    }

    /**
     * Validation par l'Administrateur : le rapport devient visible des bailleurs du projet.
     */
    public function validate(Report $report, User $by): void
    {
        if (ReportStatus::Draft !== $report->getStatus()) {
            throw BusinessRuleException::conflict('report.not_ready');
        }

        $report->validate($by);
        $this->auditLogger->log('report.validated', $report);

        $donorUser = $report->getProject()?->getDonor()?->getUser();
        if ($donorUser && Role::Donor === $donorUser->getRole()) {
            $this->notifier->notify([$donorUser], 'report_validated', ['%title%' => $report->getTitle()], ['reportId' => $report->getId()]);
        }
        $this->entityManager->flush();
    }
}
