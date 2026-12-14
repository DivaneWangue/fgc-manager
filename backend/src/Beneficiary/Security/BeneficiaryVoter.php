<?php

namespace App\Beneficiary\Security;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Données personnelles des bénéficiaires : accès limité aux rôles qui en ont
 * besoin (principe de minimisation, § 5). Financiers et bailleurs ne voient
 * que des statistiques agrégées.
 *
 * @extends Voter<string, mixed>
 */
final class BeneficiaryVoter extends Voter
{
    public const string ACCESS = 'BENEFICIARY_ACCESS';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ACCESS === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $user->hasRole(Role::Admin, Role::ProjectManager, Role::FieldAgent);
    }
}
