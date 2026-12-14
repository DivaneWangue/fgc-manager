<?php

namespace App\Finance\Security;

use App\Finance\Entity\Expense;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Entity\Project;
use App\Project\Security\ProjectAccess;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droits sur les dépenses (§ 2 et § 4.3) :
 * - saisir et soumettre : Administrateur, Financier, chef du projet, animateur
 *   responsable d'une activité du projet ;
 * - valider ou rejeter : Administrateur et Financier uniquement ;
 * - un animateur ne voit que ses propres dépenses ; un bailleur n'y a pas accès.
 *
 * @extends Voter<string, Expense|Project>
 */
final class ExpenseVoter extends Voter
{
    /** Sujet : Project. */
    public const string CREATE = 'EXPENSE_CREATE';
    public const string VIEW = 'EXPENSE_VIEW';
    public const string EDIT = 'EXPENSE_EDIT';
    public const string SUBMIT = 'EXPENSE_SUBMIT';
    public const string DECIDE = 'EXPENSE_DECIDE';

    public function __construct(private readonly ProjectAccess $access)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return (self::CREATE === $attribute && $subject instanceof Project)
            || ($subject instanceof Expense && \in_array($attribute, [self::VIEW, self::EDIT, self::SUBMIT, self::DECIDE], true));
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || Role::Donor === $user->getRole()) {
            return false;
        }

        if (self::CREATE === $attribute) {
            return !$subject->isArchived() && $this->canEnterFor($user, $subject);
        }

        $isFinance = $user->hasRole(Role::Admin, Role::Accountant);
        $isAuthor = $subject->getCreatedBy() === $user;

        return match ($attribute) {
            self::VIEW => $isFinance || $isAuthor || (Role::ProjectManager === $user->getRole() && $this->access->canView($user, $subject->getProject())),
            self::EDIT, self::SUBMIT => $subject->isEditable() && ($isFinance || $isAuthor || (Role::ProjectManager === $user->getRole() && $subject->getProject()->getManager() === $user)),
            self::DECIDE => $isFinance,
            default => false,
        };
    }

    private function canEnterFor(User $user, Project $project): bool
    {
        return match ($user->getRole()) {
            Role::Admin, Role::Accountant => true,
            Role::ProjectManager => $project->getManager() === $user,
            Role::FieldAgent => $this->access->isActivityResponsible($user, $project),
            Role::Donor => false,
        };
    }
}
