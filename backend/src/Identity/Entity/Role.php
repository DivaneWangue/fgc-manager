<?php

namespace App\Identity\Entity;

/**
 * Les cinq profils du cahier des charges (§ 2).
 */
enum Role: string
{
    case Admin = 'admin';
    case ProjectManager = 'chef_projet';
    case FieldAgent = 'animateur';
    case Accountant = 'financier';
    case Donor = 'bailleur';

    /** Rôle Symfony utilisé par #[IsGranted] et les voters. */
    public function securityRole(): string
    {
        return match ($this) {
            self::Admin => 'ROLE_ADMIN',
            self::ProjectManager => 'ROLE_PROJECT_MANAGER',
            self::FieldAgent => 'ROLE_FIELD_AGENT',
            self::Accountant => 'ROLE_ACCOUNTANT',
            self::Donor => 'ROLE_DONOR',
        };
    }

    /** La 2FA est exigée pour les comptes Administrateur et Financier (§ 4.8). */
    public function requiresTwoFactor(): bool
    {
        return \in_array($this, [self::Admin, self::Accountant], true);
    }
}
