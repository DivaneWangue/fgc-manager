<?php

namespace App\Beneficiary\Entity;

enum AgeRange: string
{
    case Under18 = 'under_18';
    case From18To35 = '18_35';
    case From36To60 = '36_60';
    case Over60 = 'over_60';

    public static function fromBirthDate(\DateTimeImmutable $birthDate, ?\DateTimeImmutable $at = null): self
    {
        $age = $birthDate->diff($at ?? new \DateTimeImmutable())->y;

        return match (true) {
            $age < 18 => self::Under18,
            $age <= 35 => self::From18To35,
            $age <= 60 => self::From36To60,
            default => self::Over60,
        };
    }

    /** « Jeune » au sens des statistiques : moins de 36 ans. */
    public function isYouth(): bool
    {
        return \in_array($this, [self::Under18, self::From18To35], true);
    }
}
