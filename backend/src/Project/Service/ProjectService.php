<?php

namespace App\Project\Service;

use App\Activity\Repository\ActivityRepository;
use App\Finance\Repository\ExpenseRepository;
use App\Identity\Entity\User;
use App\Project\Entity\Donor;
use App\Project\Entity\Project;
use App\Project\Entity\ProjectStatus;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Règles de gestion des projets (§ 4.1).
 */
final readonly class ProjectService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProjectCodeGenerator $codeGenerator,
        private DonorAccountProvisioner $donorAccounts,
        private ActivityRepository $activities,
        private ExpenseRepository $expenses,
        private AuditLogger $auditLogger,
    ) {
    }

    public function create(string $title, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate, callable $configure, User $creator): Project
    {
        self::checkDates($startDate, $endDate);

        return $this->entityManager->wrapInTransaction(function () use ($title, $startDate, $endDate, $configure, $creator) {
            $project = new Project($this->codeGenerator->next($startDate), $title, $startDate, $endDate);
            $configure($project);
            $project->setManager($project->getManager() ?? $creator);

            $this->entityManager->persist($project);
            $this->attachDonor($project, $project->getDonor());
            $this->entityManager->flush();

            $this->auditLogger->log('project.created', $project, after: ['code' => $project->getCode(), 'title' => $title]);

            return $project;
        });
    }

    public function changeDates(Project $project, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate): void
    {
        self::checkDates($startDate, $endDate);
        $project->setDates($startDate, $endDate);
    }

    public function attachDonor(Project $project, ?Donor $donor): void
    {
        $project->setDonor($donor);
        if ($donor) {
            $this->donorAccounts->ensureAccount($donor);
        }
    }

    /**
     * Le passage à « Terminé » exige que toutes les activités soient clôturées.
     */
    public function changeStatus(Project $project, ProjectStatus $status): void
    {
        $current = $project->getStatus();
        if ($current === $status) {
            return;
        }
        if (!$current->canBecome($status)) {
            throw new BusinessRuleException('project.invalid_transition', ['%from%' => $current->value, '%to%' => $status->value]);
        }
        if (ProjectStatus::Completed === $status && ($open = $this->activities->countOpenForProject($project)) > 0) {
            throw new BusinessRuleException('project.open_activities', ['%count%' => $open]);
        }

        $project->setStatus($status);
        $this->auditLogger->log('project.status_changed', $project, ['status' => $current->value], ['status' => $status->value]);
        $this->entityManager->flush();
    }

    public function setArchived(Project $project, bool $archived): void
    {
        $project->setArchived($archived);
        $this->auditLogger->log($archived ? 'project.archived' : 'project.restored', $project);
        $this->entityManager->flush();
    }

    /**
     * Un projet qui a des dépenses validées ne peut pas être supprimé, seulement archivé.
     */
    public function delete(Project $project): void
    {
        if ($this->expenses->countValidatedForProject($project) > 0) {
            throw BusinessRuleException::conflict('project.has_validated_expenses');
        }

        $this->auditLogger->log('project.deleted', $project, ['code' => $project->getCode(), 'title' => $project->getTitle()]);
        $this->entityManager->remove($project);
        $this->entityManager->flush();
    }

    private static function checkDates(\DateTimeImmutable $start, \DateTimeImmutable $end): void
    {
        if ($end < $start) {
            throw new BusinessRuleException('project.invalid_dates');
        }
    }
}
