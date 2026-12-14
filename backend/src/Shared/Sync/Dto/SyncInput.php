<?php

namespace App\Shared\Sync\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lot envoyé par l'application mobile dès que la connexion revient (§ 4.7).
 */
final readonly class SyncInput
{
    /**
     * @param list<SyncSessionInput>    $sessions
     * @param list<SyncProductionInput> $productions
     */
    public function __construct(
        #[Assert\Valid]
        #[Assert\Count(max: 200)]
        public array $sessions = [],
        #[Assert\Valid]
        #[Assert\Count(max: 200)]
        public array $productions = [],
    ) {
    }
}
