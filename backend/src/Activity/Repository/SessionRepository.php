<?php

namespace App\Activity\Repository;

use App\Activity\Entity\Session;
use App\Shared\Http\Period;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Session>
 */
class SessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Session::class);
    }

    public function searchQuery(?int $activityId, ?int $projectId, ?string $region, Period $period): QueryBuilder
    {
        $qb = $this->createQueryBuilder('s')
            ->join('s.activity', 'a')->addSelect('a')
            ->join('a.project', 'p')->addSelect('p')
            ->orderBy('s.date', 'DESC')
            ->addOrderBy('s.id', 'DESC');

        if ($activityId) {
            $qb->andWhere('a.id = :activity')->setParameter('activity', $activityId);
        }
        if ($projectId) {
            $qb->andWhere('p.id = :project')->setParameter('project', $projectId);
        }
        if ($region) {
            $qb->andWhere('s.region = :region')->setParameter('region', $region);
        }
        if ($period->from) {
            $qb->andWhere('s.date >= :from')->setParameter('from', $period->from);
        }
        if ($period->to) {
            $qb->andWhere('s.date <= :to')->setParameter('to', $period->to);
        }

        return $qb;
    }

    public function findOneByClientId(string $clientId): ?Session
    {
        return $this->findOneBy(['clientId' => $clientId]);
    }
}
