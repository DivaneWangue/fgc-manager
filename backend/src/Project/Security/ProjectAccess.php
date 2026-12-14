<?php

namespace App\Project\Security;

use App\Activity\Entity\Activity;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Entity\Donor;
use App\Project\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Périmètre des projets visibles par chaque rôle (matrice du § 2) :
 * - Administrateur et Financier : tous les projets ;
 * - Chef de projet : les projets dont il est responsable ;
 * - Animateur terrain : les projets où il est responsable d'au moins une activité ;
 * - Bailleur : les projets qu'il finance.
 */
final readonly class ProjectAccess
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Restreint une requête au périmètre de l'utilisateur.
     * $projectAlias désigne l'alias (ou le chemin) du projet dans la requête.
     */
    /**
     * Sans utilisateur (vue d'ensemble publique), aucune restriction : chiffres de toute l'organisation.
     */
    public function restrict(QueryBuilder $qb, string $projectAlias, ?User $user): QueryBuilder
    {
        if (null === $user) {
            return $qb;
        }

        $param = 'scope_user_'.preg_replace('/\W/', '_', $projectAlias);

        match ($user->getRole()) {
            Role::Admin, Role::Accountant => null,
            Role::ProjectManager => $qb->andWhere("$projectAlias.manager = :$param")->setParameter($param, $user),
            Role::FieldAgent => $qb->andWhere(\sprintf(
                'EXISTS (SELECT scope_a_%1$s.id FROM %2$s scope_a_%1$s WHERE scope_a_%1$s.project = %3$s AND scope_a_%1$s.responsible = :%1$s)',
                $param,
                Activity::class,
                $projectAlias,
            ))->setParameter($param, $user),
            Role::Donor => $qb->andWhere(\sprintf(
                '%3$s.donor IN (SELECT scope_d_%1$s.id FROM %2$s scope_d_%1$s WHERE scope_d_%1$s.user = :%1$s)',
                $param,
                Donor::class,
                $projectAlias,
            ))->setParameter($param, $user),
        };

        return $qb;
    }

    public function canView(User $user, Project $project): bool
    {
        return match ($user->getRole()) {
            Role::Admin, Role::Accountant => true,
            Role::ProjectManager => $project->getManager() === $user,
            Role::FieldAgent => $this->isActivityResponsible($user, $project),
            Role::Donor => null !== $project->getDonor() && $project->getDonor()->getUser() === $user,
        };
    }

    public function isActivityResponsible(User $user, Project $project): bool
    {
        return (bool) $this->entityManager->createQueryBuilder()
            ->select('COUNT(a.id)')
            ->from(Activity::class, 'a')
            ->where('a.project = :project AND a.responsible = :user')
            ->setParameter('project', $project)->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
