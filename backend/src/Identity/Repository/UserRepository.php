<?php

namespace App\Identity\Repository;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    /**
     * @return list<User>
     */
    public function findActiveByRoles(Role ...$roles): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.role IN (:roles)')
            ->andWhere('u.active = true')
            ->setParameter('roles', $roles)
            ->getQuery()
            ->getResult();
    }

    public function searchQuery(?string $search, ?Role $role, ?bool $active): QueryBuilder
    {
        $qb = $this->createQueryBuilder('u')->orderBy('u.lastName')->addOrderBy('u.firstName');

        if ($search) {
            $qb->andWhere('LOWER(u.firstName) LIKE :q OR LOWER(u.lastName) LIKE :q OR u.email LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($search).'%');
        }
        if ($role) {
            $qb->andWhere('u.role = :role')->setParameter('role', $role);
        }
        if (null !== $active) {
            $qb->andWhere('u.active = :active')->setParameter('active', $active);
        }

        return $qb;
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword, $user->mustChangePassword());
        $this->getEntityManager()->flush();
    }
}
