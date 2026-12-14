<?php

namespace App\Reporting\Service;

use App\Activity\Entity\Session;
use App\Agr\Service\AgrStatistics;
use App\Beneficiary\Service\ReachStatistics;
use App\Finance\Entity\Expense;
use App\Finance\Entity\ExpenseStatus;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Entity\Indicator;
use App\Project\Entity\IndicatorType;
use App\Project\Entity\Project;
use App\Project\Entity\ProjectStatus;
use App\Project\Security\ProjectAccess;
use App\Shared\Http\Money;
use App\Shared\Http\Period;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Tableaux de bord (§ 4.5), calculés en temps réel sur le périmètre de
 * l'utilisateur. Filtres : période, région, bailleur, axe stratégique, projet.
 */
final readonly class DashboardService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProjectAccess $access,
        private ReachStatistics $reach,
        private AgrStatistics $agr,
    ) {
    }

    /**
     * @param array{projectId?: ?int, region?: ?string, donorId?: ?int, axisId?: ?int} $filters
     *
     * @return array<string, mixed>
     */
    /**
     * Sans utilisateur : vue d'ensemble publique (toute l'organisation, sans les éléments internes).
     */
    public function build(?User $user, Period $period, array $filters): array
    {
        $projects = $this->projectQuery($user, $filters)->getQuery()->getResult();
        $projectIds = array_map(static fn (Project $p) => $p->getId(), $projects);

        $active = array_filter($projects, static fn (Project $p) => ProjectStatus::InProgress === $p->getStatus());
        $totalBudget = array_reduce($projects, static fn (string $sum, Project $p) => Money::add($sum, $p->getTotalBudget()), '0.00');

        $spentByProject = $this->spentByProject($projectIds, $period);
        $spent = array_reduce($spentByProject, static fn (string $sum, string $v) => Money::add($sum, $v), '0.00');

        $reach = $projectIds
            ? $this->reach->compute($user, $period, ['projectIds' => $projectIds])
            : $this->reach->compute($user, $period, ['projectIds' => [0]]);

        $dashboard = [
            'filters' => [
                'from' => $period->from?->format('Y-m-d'),
                'to' => $period->to?->format('Y-m-d'),
            ] + $filters,
            'projects' => [
                'total' => \count($projects),
                'active' => \count($active),
                'byStatus' => $this->countByStatus($projects),
            ],
            'budget' => [
                'total' => $totalBudget,
                'spent' => $spent,
                'consumptionRate' => Money::percent($spent, $totalBudget),
            ],
            'beneficiaries' => $reach,
            'hectaresReforested' => $this->hectares($projectIds),
            'environmentalIndicators' => $this->environmentalIndicators($projectIds),
            'monthlySessions' => $this->monthlySessions($projectIds, $period),
            'projectsBudget' => array_values(array_map(static fn (Project $p) => [
                'id' => $p->getId(),
                'code' => $p->getCode(),
                'title' => $p->getTitle(),
                'region' => $p->getRegion(),
                'status' => $p->getStatus()->value,
                'budget' => $p->getTotalBudget(),
                'spent' => $spentByProject[$p->getId()] ?? '0.00',
                'consumptionRate' => Money::percent($spentByProject[$p->getId()] ?? '0', $p->getTotalBudget()),
            ], $projects)),
            'regions' => $this->regions($projects),
        ];

        // Ventes BioFerNa : chiffres globaux, visibles par l'équipe et sur la vue publique
        if (null === $user || Role::Donor !== $user->getRole()) {
            $dashboard['agr'] = $this->agr->compute($period);
        }
        // Dépenses en attente : réservées aux rôles internes
        if (null !== $user && Role::Donor !== $user->getRole()) {
            $dashboard['pendingExpenses'] = $this->pendingExpenses($projectIds);
        }

        return $dashboard;
    }

    /**
     * @param array{projectId?: ?int, region?: ?string, donorId?: ?int, axisId?: ?int} $filters
     */
    private function projectQuery(?User $user, array $filters): QueryBuilder
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Project::class, 'p')
            ->where('p.archived = false')
            ->orderBy('p.code', 'ASC');
        $this->access->restrict($qb, 'p', $user);

        if (!empty($filters['projectId'])) {
            $qb->andWhere('p.id = :projectId')->setParameter('projectId', $filters['projectId']);
        }
        if (!empty($filters['region'])) {
            $qb->andWhere('p.region = :region')->setParameter('region', $filters['region']);
        }
        if (!empty($filters['donorId'])) {
            $qb->andWhere('IDENTITY(p.donor) = :donorId')->setParameter('donorId', $filters['donorId']);
        }
        if (!empty($filters['axisId'])) {
            $qb->andWhere('IDENTITY(p.strategicAxis) = :axisId')->setParameter('axisId', $filters['axisId']);
        }

        return $qb;
    }

    /**
     * @param list<int> $projectIds
     *
     * @return array<int, string>
     */
    private function spentByProject(array $projectIds, Period $period): array
    {
        if (!$projectIds) {
            return [];
        }

        $qb = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(e.project) AS id, SUM(e.amount) AS total')
            ->from(Expense::class, 'e')
            ->where('e.project IN (:ids) AND e.status = :validated')
            ->groupBy('e.project')
            ->setParameter('ids', $projectIds)
            ->setParameter('validated', ExpenseStatus::Validated->value);
        if ($period->from) {
            $qb->andWhere('e.date >= :from')->setParameter('from', $period->from);
        }
        if ($period->to) {
            $qb->andWhere('e.date <= :to')->setParameter('to', $period->to);
        }

        $totals = [];
        foreach ($qb->getQuery()->getArrayResult() as $row) {
            $totals[(int) $row['id']] = Money::normalize($row['total']);
        }

        return $totals;
    }

    /**
     * @param list<Project> $projects
     *
     * @return array<string, int>
     */
    private function countByStatus(array $projects): array
    {
        $counts = array_fill_keys(array_map(static fn (ProjectStatus $s) => $s->value, ProjectStatus::cases()), 0);
        foreach ($projects as $project) {
            ++$counts[$project->getStatus()->value];
        }

        return $counts;
    }

    /**
     * Hectares reboisés : somme des indicateurs environnementaux exprimés en hectares.
     *
     * @param list<int> $projectIds
     */
    private function hectares(array $projectIds): string
    {
        if (!$projectIds) {
            return '0.00';
        }

        return Money::normalize($this->entityManager->createQueryBuilder()
            ->select('COALESCE(SUM(i.achievedValue), 0)')
            ->from(Indicator::class, 'i')
            ->where('i.project IN (:ids) AND i.type = :type AND LOWER(i.unit) IN (:units)')
            ->setParameter('ids', $projectIds)
            ->setParameter('type', IndicatorType::Environmental)
            ->setParameter('units', ['ha', 'hectare', 'hectares'])
            ->getQuery()->getSingleScalarResult());
    }

    /**
     * @param list<int> $projectIds
     *
     * @return list<array{name: string, unit: string, target: string, achieved: string, rate: float}>
     */
    private function environmentalIndicators(array $projectIds): array
    {
        if (!$projectIds) {
            return [];
        }

        $rows = $this->entityManager->createQueryBuilder()
            ->select('i.name AS name, i.unit AS unit, SUM(i.targetValue) AS target, SUM(i.achievedValue) AS achieved')
            ->from(Indicator::class, 'i')
            ->where('i.project IN (:ids) AND i.type = :type')
            ->groupBy('i.name, i.unit')
            ->orderBy('i.name')
            ->setParameter('ids', $projectIds)
            ->setParameter('type', IndicatorType::Environmental)
            ->getQuery()->getArrayResult();

        return array_map(static fn ($r) => [
            'name' => $r['name'],
            'unit' => $r['unit'],
            'target' => Money::normalize($r['target']),
            'achieved' => Money::normalize($r['achieved']),
            'rate' => Money::percent((string) $r['achieved'], (string) $r['target']),
        ], $rows);
    }

    /**
     * Nombre de sessions et de participants déclarés par mois (12 derniers mois par défaut).
     *
     * @param list<int> $projectIds
     *
     * @return list<array{month: string, sessions: int, participants: int}>
     */
    private function monthlySessions(array $projectIds, Period $period): array
    {
        $to = $period->to ?? new \DateTimeImmutable('today');
        $from = $period->from ?? $to->modify('first day of this month')->modify('-11 months');

        $months = [];
        for ($cursor = $from->modify('first day of this month'); $cursor <= $to; $cursor = $cursor->modify('+1 month')) {
            $months[$cursor->format('Y-m')] = ['month' => $cursor->format('Y-m'), 'sessions' => 0, 'participants' => 0];
        }
        if (!$projectIds) {
            return array_values($months);
        }

        $sessions = $this->entityManager->createQueryBuilder()
            ->select('s.date AS date, s.participantsCount AS participants')
            ->from(Session::class, 's')
            ->join('s.activity', 'a')
            ->where('a.project IN (:ids) AND s.date BETWEEN :from AND :to')
            ->setParameter('ids', $projectIds)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()->getArrayResult();

        foreach ($sessions as $session) {
            $key = $session['date']->format('Y-m');
            if (isset($months[$key])) {
                ++$months[$key]['sessions'];
                $months[$key]['participants'] += (int) $session['participants'];
            }
        }

        return array_values($months);
    }

    /**
     * @param list<int> $projectIds
     *
     * @return array{submitted: int, amount: string}
     */
    private function pendingExpenses(array $projectIds): array
    {
        if (!$projectIds) {
            return ['submitted' => 0, 'amount' => '0.00'];
        }

        $row = $this->entityManager->createQueryBuilder()
            ->select('COUNT(e.id) AS total, COALESCE(SUM(e.amount), 0) AS amount')
            ->from(Expense::class, 'e')
            ->where('e.project IN (:ids) AND e.status = :submitted')
            ->setParameter('ids', $projectIds)
            ->setParameter('submitted', ExpenseStatus::Submitted->value)
            ->getQuery()->getSingleResult();

        return ['submitted' => (int) $row['total'], 'amount' => Money::normalize($row['amount'])];
    }

    /**
     * Projets par région, pour la carte (§ 4.5).
     *
     * @param list<Project> $projects
     *
     * @return list<array{region: string, projects: int, budget: string}>
     */
    private function regions(array $projects): array
    {
        $regions = [];
        foreach ($projects as $project) {
            $region = $project->getRegion() ?? '—';
            $regions[$region] ??= ['region' => $region, 'projects' => 0, 'budget' => '0.00'];
            ++$regions[$region]['projects'];
            $regions[$region]['budget'] = Money::add($regions[$region]['budget'], $project->getTotalBudget());
        }

        return array_values($regions);
    }
}
