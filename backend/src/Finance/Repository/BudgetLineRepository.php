<?php

namespace App\Finance\Repository;

use App\Finance\Entity\BudgetLine;
use App\Project\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BudgetLine>
 */
class BudgetLineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BudgetLine::class);
    }

    /**
     * Somme des montants prévus du projet, en excluant éventuellement une ligne.
     */
    public function sumPlanned(Project $project, ?BudgetLine $except = null): string
    {
        $qb = $this->createQueryBuilder('l')
            ->select('COALESCE(SUM(l.plannedAmount), 0)')
            ->where('l.project = :project')
            ->setParameter('project', $project);

        if ($except?->getId()) {
            $qb->andWhere('l.id != :except')->setParameter('except', $except->getId());
        }

        return (string) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return list<BudgetLine>
     */
    public function findForProject(Project $project): array
    {
        return $this->findBy(['project' => $project], ['category' => 'ASC']);
    }
}
