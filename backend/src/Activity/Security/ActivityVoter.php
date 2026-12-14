<?php

namespace App\Activity\Security;

use App\Activity\Entity\Activity;
use App\Activity\Entity\Session;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Security\ProjectVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droits sur les activités et les sessions de terrain (§ 2) :
 * - les modifier : Administrateur ou chef du projet ;
 * - y saisir des sessions et des présences : en plus, l'animateur responsable de l'activité.
 *
 * @extends Voter<string, Activity|Session>
 */
final class ActivityVoter extends Voter
{
    public const string VIEW = 'ACTIVITY_VIEW';
    public const string EDIT = 'ACTIVITY_EDIT';
    /** Saisie terrain : sessions et présences. */
    public const string FIELD_ENTRY = 'ACTIVITY_FIELD_ENTRY';

    public function __construct(private readonly Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return ($subject instanceof Activity || $subject instanceof Session)
            && \in_array($attribute, [self::VIEW, self::EDIT, self::FIELD_ENTRY], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $activity = $subject instanceof Session ? $subject->getActivity() : $subject;
        $project = $activity->getProject();

        return match ($attribute) {
            self::VIEW => $this->security->isGranted(ProjectVoter::VIEW, $project),
            self::EDIT => $this->security->isGranted(ProjectVoter::EDIT, $project),
            self::FIELD_ENTRY => !$project->isArchived() && (
                $this->security->isGranted(ProjectVoter::EDIT, $project)
                || (Role::FieldAgent === $user->getRole() && $activity->getResponsible() === $user)
            ),
            default => false,
        };
    }
}
