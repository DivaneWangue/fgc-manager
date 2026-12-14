<?php

namespace App\Activity\Repository;

use App\Activity\Entity\Activity;
use App\Activity\Entity\ActivityStatus;
use App\Project\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activity>
 */
class ActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activity::class);
    }

    public function searchQuery(?Project $project, ?ActivityStatus $status, ?int $responsibleId): QueryBuilder
    {
        $qb = $this->createQueryBuilder('a')
            ->join('a.project', 'p')->addSelect('p')
            ->leftJoin('a.responsible', 'r')->addSelect('r')
            ->orderBy('a.plannedStartDate', 'ASC')
            ->addOrderBy('a.id', 'ASC');

        if ($project) {
            $qb->andWhere('a.project = :project')->setParameter('project', $project);
        }
        if ($status) {
            $qb->andWhere('a.status = :status')->setParameter('status', $status);
        }
        if ($responsibleId) {
            $qb->andWhere('r.id = :responsible')->setParameter('responsible', $responsibleId);
        }

        return $qb;
    }

    public function countOpenForProject(Project $project): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.project = :project')
            ->andWhere('a.status NOT IN (:closed)')
            ->setParameter('project', $project)
            ->setParameter('closed', [ActivityStatus::Completed, ActivityStatus::Cancelled])
            ->getQuery()
            ->getSingleScalarResult();
    }
}
