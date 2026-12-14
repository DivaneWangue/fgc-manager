<?php

namespace App\Agr\Security;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Droits du module AGR (§ 2) :
 * - consulter le détail : tous sauf le bailleur, qui n'a que la synthèse ;
 * - enregistrer une production : Administrateur, Chef de projet, Animateur ;
 * - enregistrer une vente : Administrateur, Chef de projet ;
 * - gérer les produits et corriger un stock : Administrateur.
 *
 * @extends Voter<string, null>
 */
final class AgrVoter extends Voter
{
    public const string VIEW = 'AGR_VIEW';
    public const string SUMMARY = 'AGR_SUMMARY';
    public const string RECORD_PRODUCTION = 'AGR_RECORD_PRODUCTION';
    public const string RECORD_SALE = 'AGR_RECORD_SALE';
    public const string MANAGE = 'AGR_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'AGR_');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::SUMMARY => true,
            self::VIEW => Role::Donor !== $user->getRole(),
            self::RECORD_PRODUCTION => $user->hasRole(Role::Admin, Role::ProjectManager, Role::FieldAgent),
            self::RECORD_SALE => $user->hasRole(Role::Admin, Role::ProjectManager),
            self::MANAGE => $user->isAdmin(),
            default => false,
        };
    }
}
