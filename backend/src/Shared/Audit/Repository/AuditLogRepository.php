<?php

namespace App\Shared\Audit\Repository;

use App\Shared\Audit\Entity\AuditLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLog::class);
    }

    public function searchQuery(?string $action, ?string $entityType, ?int $entityId, ?int $userId, ?\DateTimeImmutable $from, ?\DateTimeImmutable $to): QueryBuilder
    {
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')->addSelect('u')
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');

        if ($action) {
            $qb->andWhere('a.action LIKE :action')->setParameter('action', $action.'%');
        }
        if ($entityType) {
            $qb->andWhere('a.entityType = :type')->setParameter('type', $entityType);
        }
        if ($entityId) {
            $qb->andWhere('a.entityId = :entityId')->setParameter('entityId', $entityId);
        }
        if ($userId) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $userId);
        }
        if ($from) {
            $qb->andWhere('a.createdAt >= :from')->setParameter('from', $from);
        }
        if ($to) {
            $qb->andWhere('a.createdAt < :to')->setParameter('to', $to->modify('+1 day'));
        }

        return $qb;
    }
}
