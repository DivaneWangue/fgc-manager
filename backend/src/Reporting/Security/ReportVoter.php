<?php

namespace App\Reporting\Security;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Security\ProjectAccess;
use App\Reporting\Entity\Report;
use App\Reporting\Entity\ReportStatus;
use App\Reporting\Entity\ReportType;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droits sur les rapports (§ 2 et § 4.6) :
 * - Administrateur : tout, dont la validation ;
 * - Chef de projet : rapports (brouillons) de ses projets ;
 * - Financier : rapports financiers et consolidés ;
 * - Bailleur : téléchargement des rapports validés de ses projets uniquement.
 *
 * @extends Voter<string, Report>
 */
final class ReportVoter extends Voter
{
    public const string VIEW = 'REPORT_VIEW';
    public const string EDIT = 'REPORT_EDIT';
    public const string VALIDATE = 'REPORT_VALIDATE';

    public function __construct(private readonly ProjectAccess $access)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Report && \in_array($attribute, [self::VIEW, self::EDIT, self::VALIDATE], true);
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

        return match ($attribute) {
            self::VIEW => $this->canView($user, $subject),
            self::EDIT => ReportStatus::Validated !== $subject->getStatus() && $this->canCreate($user, $subject->getType(), $subject->getProject()),
            default => false,
        };
    }

    public function canCreate(User $user, ReportType $type, ?\App\Project\Entity\Project $project): bool
    {
        return match ($user->getRole()) {
            Role::Admin => true,
            Role::Accountant => ReportType::Activity !== $type,
            Role::ProjectManager => null !== $project && $project->getManager() === $user,
            default => false,
        };
    }

    private function canView(User $user, Report $report): bool
    {
        $project = $report->getProject();

        return match ($user->getRole()) {
            Role::Accountant => ReportType::Activity !== $report->getType(),
            Role::ProjectManager => null !== $project && $project->getManager() === $user,
            Role::Donor => ReportStatus::Validated === $report->getStatus() && null !== $project && $this->access->canView($user, $project),
            default => false,
        };
    }
}
