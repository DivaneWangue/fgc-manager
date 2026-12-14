<?php

namespace App\Shared\Http;

/**
 * Calculs sur les montants (stockés en DECIMAL, donc manipulés en chaînes).
 */
final class Money
{
    public static function add(?string $a, ?string $b): string
    {
        return bcadd($a ?? '0', $b ?? '0', 2);
    }

    public static function sub(?string $a, ?string $b): string
    {
        return bcsub($a ?? '0', $b ?? '0', 2);
    }

    public static function mul(?string $a, ?string $b): string
    {
        return bcmul($a ?? '0', $b ?? '0', 2);
    }

    public static function compare(?string $a, ?string $b): int
    {
        return bccomp($a ?? '0', $b ?? '0', 2);
    }

    public static function normalize(int|float|string|null $value): string
    {
        return bcadd((string) ($value ?? '0'), '0', 2);
    }

    /** Pourcentage arrondi à une décimale, 0 si le total est nul. */
    public static function percent(?string $part, ?string $total): float
    {
        if (0 === bccomp($total ?? '0', '0', 2)) {
            return 0.0;
        }

        return round((float) bcdiv(bcmul($part ?? '0', '100', 4), $total, 4), 1);
    }
}
