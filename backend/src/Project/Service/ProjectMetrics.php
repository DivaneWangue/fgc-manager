<?php

namespace App\Project\Service;

use App\Activity\Entity\Activity;
use App\Activity\Entity\Attendance;
use App\Finance\Entity\Expense;
use App\Finance\Entity\ExpenseStatus;
use App\Project\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Indicateurs de synthèse d'une liste de projets, calculés en trois requêtes
 * quel que soit le nombre de projets : budget consommé (dépenses validées),
 * avancement moyen des activités et bénéficiaires distincts.
 */
final readonly class ProjectMetrics
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param list<Project> $projects
     *
     * @return array<int, array{spent: string, progress: int, beneficiaries: int, activities: int}>
     */
    public function forProjects(array $projects): array
    {
        $ids = array_values(array_filter(array_map(static fn (Project $p) => $p->getId(), $projects)));
        $metrics = array_fill_keys($ids, ['spent' => '0.00', 'progress' => 0, 'beneficiaries' => 0, 'activities' => 0]);
        if (!$ids) {
            return $metrics;
        }

        $spent = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(e.project) AS id, SUM(e.amount) AS total')
            ->from(Expense::class, 'e')
            ->where('e.project IN (:ids) AND e.status = :validated')
            ->groupBy('e.project')
            ->setParameter('ids', $ids)
            ->setParameter('validated', ExpenseStatus::Validated->value)
            ->getQuery()->getArrayResult();
        foreach ($spent as $row) {
            $metrics[(int) $row['id']]['spent'] = bcadd((string) $row['total'], '0', 2);
        }

        $progress = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(a.project) AS id, AVG(a.progress) AS progress, COUNT(a.id) AS total')
            ->from(Activity::class, 'a')
            ->where('a.project IN (:ids)')
            ->groupBy('a.project')
            ->setParameter('ids', $ids)
            ->getQuery()->getArrayResult();
        foreach ($progress as $row) {
            $metrics[(int) $row['id']]['progress'] = (int) round((float) $row['progress']);
            $metrics[(int) $row['id']]['activities'] = (int) $row['total'];
        }

        $reach = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(a.project) AS id, COUNT(DISTINCT IDENTITY(att.beneficiary)) AS total')
            ->from(Attendance::class, 'att')
            ->join('att.session', 's')
            ->join('s.activity', 'a')
            ->where('a.project IN (:ids)')
            ->groupBy('a.project')
            ->setParameter('ids', $ids)
            ->getQuery()->getArrayResult();
        foreach ($reach as $row) {
            $metrics[(int) $row['id']]['beneficiaries'] = (int) $row['total'];
        }

        return $metrics;
    }

    /**
     * @return array{spent: string, progress: int, beneficiaries: int, activities: int}
     */
    public function forProject(Project $project): array
    {
        return $this->forProjects([$project])[$project->getId()];
    }
}
