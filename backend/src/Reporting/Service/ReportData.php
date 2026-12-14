<?php

namespace App\Reporting\Service;

use App\Activity\Entity\Activity;
use App\Activity\Entity\Session;
use App\Finance\Entity\Expense;
use App\Finance\Entity\ExpenseStatus;
use App\Finance\Entity\Revenue;
use App\Finance\Service\BudgetService;
use App\Identity\Entity\User;
use App\Project\Entity\Indicator;
use App\Project\Entity\Project;
use App\Reporting\Entity\Report;
use App\Reporting\Entity\ReportType;
use App\Beneficiary\Service\ReachStatistics;
use App\Shared\Http\Money;
use App\Shared\Http\Period;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Rassemble les données d'un rapport (activité, financier ou consolidé) pour
 * le PDF et l'export tableur.
 */
final readonly class ReportData
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BudgetService $budget,
        private ReachStatistics $reach,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function collect(Report $report): array
    {
        $period = new Period($report->getPeriodStart(), $report->getPeriodEnd());
        $projects = $report->getProject()
            ? [$report->getProject()]
            : $this->entityManager->getRepository(Project::class)->findBy(['archived' => false], ['code' => 'ASC']);

        $data = [
            'report' => $report,
            'periodStart' => $report->getPeriodStart(),
            'periodEnd' => $report->getPeriodEnd(),
            'generatedAt' => new \DateTimeImmutable(),
            'projects' => [],
        ];

        $withActivity = ReportType::Financial !== $report->getType();
        $withFinance = ReportType::Activity !== $report->getType();

        foreach ($projects as $project) {
            $section = ['project' => $project];
            if ($withActivity) {
                $section['activities'] = $this->entityManager->getRepository(Activity::class)->findBy(['project' => $project], ['plannedStartDate' => 'ASC']);
                $section['sessions'] = $this->sessions($project, $period);
                $section['indicators'] = $this->entityManager->getRepository(Indicator::class)->findBy(['project' => $project], ['type' => 'ASC']);
            }
            if ($withFinance) {
                $section['budget'] = $this->budget->summary($project);
                $section['expenses'] = $this->validatedExpenses($project, $period);
                $section['revenues'] = $this->revenues($project, $period);
                $section['periodSpent'] = array_reduce($section['expenses'], static fn (string $s, Expense $e) => Money::add($s, $e->getAmount()), '0.00');
                $section['periodRevenue'] = array_reduce($section['revenues'], static fn (string $s, Revenue $r) => Money::add($s, $r->getAmount()), '0.00');
            }
            $data['projects'][] = $section;
        }

        if ($withActivity && $report->getGeneratedBy() instanceof User) {
            $data['reach'] = $this->reach->compute($report->getGeneratedBy(), $period, [
                'projectIds' => array_map(static fn (Project $p) => (int) $p->getId(), $projects) ?: [0],
            ]);
        }

        return $data;
    }

    /** @return list<Session> */
    private function sessions(Project $project, Period $period): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('s')
            ->from(Session::class, 's')
            ->join('s.activity', 'a')
            ->where('a.project = :project AND s.date BETWEEN :from AND :to')
            ->orderBy('s.date')
            ->setParameter('project', $project)->setParameter('from', $period->from)->setParameter('to', $period->to)
            ->getQuery()->getResult();
    }

    /** @return list<Expense> */
    private function validatedExpenses(Project $project, Period $period): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Expense::class, 'e')
            ->where('e.project = :project AND e.status = :validated AND e.date BETWEEN :from AND :to')
            ->orderBy('e.date')
            ->setParameter('project', $project)->setParameter('validated', ExpenseStatus::Validated->value)->setParameter('from', $period->from)->setParameter('to', $period->to)
            ->getQuery()->getResult();
    }

    /** @return list<Revenue> */
    private function revenues(Project $project, Period $period): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('r')
            ->from(Revenue::class, 'r')
            ->where('r.project = :project AND r.date BETWEEN :from AND :to')
            ->orderBy('r.date')
            ->setParameter('project', $project)->setParameter('from', $period->from)->setParameter('to', $period->to)
            ->getQuery()->getResult();
    }
}
