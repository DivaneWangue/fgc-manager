<?php

namespace App\Project\Security;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Entity\Project;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droits sur un projet (matrice du § 2).
 *
 * @extends Voter<string, Project>
 */
final class ProjectVoter extends Voter
{
    /** Consulter le projet. */
    public const string VIEW = 'PROJECT_VIEW';
    /** Modifier les informations, les activités, les indicateurs et les documents. */
    public const string EDIT = 'PROJECT_EDIT';
    /** Changer le statut, archiver ou supprimer : Administrateur uniquement. */
    public const string MANAGE = 'PROJECT_MANAGE';
    /** Gérer les lignes budgétaires. */
    public const string BUDGET = 'PROJECT_BUDGET';
    /** Consulter le suivi financier (budget, écarts, dépenses). */
    public const string FINANCE_VIEW = 'PROJECT_FINANCE_VIEW';

    public function __construct(private readonly ProjectAccess $access)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Project
            && \in_array($attribute, [self::VIEW, self::EDIT, self::MANAGE, self::BUDGET, self::FINANCE_VIEW], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        $isManager = Role::ProjectManager === $user->getRole() && $subject->getManager() === $user;

        return match ($attribute) {
            self::VIEW => $this->access->canView($user, $subject),
            self::EDIT => $isManager && !$subject->isArchived(),
            self::MANAGE => false,
            self::BUDGET => ($isManager || Role::Accountant === $user->getRole()) && !$subject->isArchived(),
            self::FINANCE_VIEW => $isManager || Role::Accountant === $user->getRole(),
            default => false,
        };
    }
}
