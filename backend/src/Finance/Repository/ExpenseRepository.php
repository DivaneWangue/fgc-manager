<?php

namespace App\Finance\Repository;

use App\Finance\Entity\Expense;
use App\Finance\Entity\ExpenseStatus;
use App\Project\Entity\Project;
use App\Shared\Http\Period;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Expense>
 */
class ExpenseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Expense::class);
    }

    public function searchQuery(?int $projectId, ?ExpenseStatus $status, Period $period, ?string $search): QueryBuilder
    {
        $qb = $this->createQueryBuilder('e')
            ->join('e.project', 'p')->addSelect('p')
            ->join('e.budgetLine', 'l')->addSelect('l')
            ->leftJoin('e.createdBy', 'cb')->addSelect('cb')
            ->orderBy('e.date', 'DESC')
            ->addOrderBy('e.id', 'DESC');

        if ($projectId) {
            $qb->andWhere('p.id = :project')->setParameter('project', $projectId);
        }
        if ($status) {
            $qb->andWhere('e.status = :status')->setParameter('status', $status->value);
        }
        if ($period->from) {
            $qb->andWhere('e.date >= :from')->setParameter('from', $period->from);
        }
        if ($period->to) {
            $qb->andWhere('e.date <= :to')->setParameter('to', $period->to);
        }
        if ($search) {
            $qb->andWhere('LOWER(e.label) LIKE :q')->setParameter('q', '%'.mb_strtolower($search).'%');
        }

        return $qb;
    }

    /**
     * Montant réalisé par ligne budgétaire : dépenses validées uniquement (§ 4.3).
     *
     * @return array<int, string> id de ligne → montant
     */
    public function validatedTotalsByLine(Project $project, ?\DateTimeImmutable $until = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->select('IDENTITY(e.budgetLine) AS lineId, SUM(e.amount) AS total')
            ->where('e.project = :project')
            ->andWhere('e.status = :validated')
            ->groupBy('e.budgetLine')
            ->setParameter('project', $project)
            ->setParameter('validated', ExpenseStatus::Validated->value);

        if ($until) {
            $qb->andWhere('e.date <= :until')->setParameter('until', $until);
        }

        $totals = [];
        foreach ($qb->getQuery()->getArrayResult() as $row) {
            $totals[(int) $row['lineId']] = (string) $row['total'];
        }

        return $totals;
    }

    public function countValidatedForProject(Project $project): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.project = :project AND e.status = :validated')
            ->setParameter('project', $project)
            ->setParameter('validated', ExpenseStatus::Validated->value)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
