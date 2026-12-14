<?php

namespace App\Project\Repository;

use App\Project\Entity\Project;
use App\Project\Entity\ProjectStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @param array{search?: ?string, status?: ?ProjectStatus, region?: ?string, donorId?: ?int, axisId?: ?int, includeArchived?: bool} $filters
     */
    public function searchQuery(array $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.donor', 'd')->addSelect('d')
            ->leftJoin('p.manager', 'm')->addSelect('m')
            ->leftJoin('p.strategicAxis', 'ax')->addSelect('ax')
            ->orderBy('p.createdAt', 'DESC');

        if (empty($filters['includeArchived'])) {
            $qb->andWhere('p.archived = false');
        }
        if (!empty($filters['search'])) {
            $qb->andWhere('LOWER(p.title) LIKE :q OR LOWER(p.code) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($filters['search']).'%');
        }
        if (!empty($filters['status'])) {
            $qb->andWhere('p.status = :status')->setParameter('status', $filters['status']);
        }
        if (!empty($filters['region'])) {
            $qb->andWhere('p.region = :region')->setParameter('region', $filters['region']);
        }
        if (!empty($filters['donorId'])) {
            $qb->andWhere('d.id = :donorId')->setParameter('donorId', $filters['donorId']);
        }
        if (!empty($filters['axisId'])) {
            $qb->andWhere('ax.id = :axisId')->setParameter('axisId', $filters['axisId']);
        }

        return $qb;
    }

    /** Dernier numéro de séquence utilisé pour une année (FGC-2026-007 → 7). */
    public function lastSequenceForYear(int $year): int
    {
        $codes = $this->createQueryBuilder('p')
            ->select('p.code')
            ->where('p.code LIKE :prefix')
            ->setParameter('prefix', \sprintf('FGC-%d-%%', $year))
            ->getQuery()
            ->getSingleColumnResult();

        $max = 0;
        foreach ($codes as $code) {
            $max = max($max, (int) substr((string) $code, \strlen("FGC-$year-")));
        }

        return $max;
    }
}
