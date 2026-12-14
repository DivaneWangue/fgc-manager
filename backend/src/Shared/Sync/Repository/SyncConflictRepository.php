<?php

namespace App\Shared\Sync\Repository;

use App\Shared\Sync\Entity\SyncConflict;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SyncConflict>
 */
class SyncConflictRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SyncConflict::class);
    }
}
