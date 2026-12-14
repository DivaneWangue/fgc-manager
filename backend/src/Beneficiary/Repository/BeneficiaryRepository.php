<?php

namespace App\Beneficiary\Repository;

use App\Beneficiary\Entity\Beneficiary;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Beneficiary>
 */
class BeneficiaryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Beneficiary::class);
    }

    /**
     * Recherche un doublon : même nom et même téléphone, ou même nom et même village (§ 4.2).
     */
    public function findDuplicate(string $nameKey, ?string $phoneKey, ?string $villageKey): ?Beneficiary
    {
        if ($phoneKey) {
            $match = $this->findOneBy(['nameKey' => $nameKey, 'phoneKey' => $phoneKey]);
            if ($match) {
                return $match;
            }
        }
        if ($villageKey) {
            return $this->findOneBy(['nameKey' => $nameKey, 'villageKey' => $villageKey]);
        }

        return null;
    }

    public function searchQuery(?string $search, ?string $region): QueryBuilder
    {
        $qb = $this->createQueryBuilder('b')->orderBy('b.lastName')->addOrderBy('b.firstName');

        if ($search) {
            $qb->andWhere('b.nameKey LIKE :q OR b.phoneKey LIKE :phone')
                ->setParameter('q', '%'.Beneficiary::normalizeName($search).'%')
                ->setParameter('phone', '%'.(Beneficiary::normalizePhone($search) ?? '#').'%');
        }
        if ($region) {
            $qb->andWhere('b.region = :region')->setParameter('region', $region);
        }

        return $qb;
    }
}
