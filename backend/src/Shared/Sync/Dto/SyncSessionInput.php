<?php

namespace App\Shared\Sync\Dto;

use App\Beneficiary\Dto\BeneficiaryInput;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Session saisie hors connexion sur l'application mobile.
 */
final readonly class SyncSessionInput
{
    /**
     * @param list<BeneficiaryInput> $beneficiaries
     */
    public function __construct(
        /** Identifiant généré par le téléphone (UUID), stable entre deux envois. */
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $clientId = '',
        #[Assert\NotBlank]
        #[Assert\Positive]
        public int $activityId = 0,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $date = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $location = '',
        #[Assert\Length(max: 255)]
        public ?string $theme = null,
        #[Assert\PositiveOrZero]
        public ?int $participantsCount = null,
        #[Assert\Length(max: 100)]
        public ?string $region = null,
        #[Assert\Length(max: 150)]
        public ?string $medium = null,
        #[Assert\Range(min: -90, max: 90)]
        public ?float $latitude = null,
        #[Assert\Range(min: -180, max: 180)]
        public ?float $longitude = null,
        /**
         * Date de la dernière version serveur connue du téléphone (« updatedAt »
         * reçu lors de la synchronisation précédente). Absente pour une création.
         */
        public ?string $baseUpdatedAt = null,
        #[Assert\Valid]
        #[Assert\Count(max: 500)]
        public array $beneficiaries = [],
    ) {
    }
}
