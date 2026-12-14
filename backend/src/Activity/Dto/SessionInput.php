<?php

namespace App\Activity\Dto;

use App\Beneficiary\Dto\BeneficiaryInput;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Saisie d'une session de terrain, avec éventuellement la liste des présents
 * (nouveaux bénéficiaires ou personnes déjà enregistrées).
 */
final readonly class SessionInput
{
    /**
     * @param list<int>              $beneficiaryIds bénéficiaires déjà enregistrés
     * @param list<BeneficiaryInput> $beneficiaries  nouveaux bénéficiaires (dédoublonnés à l'enregistrement)
     */
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Date]
        public ?string $date = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 255)]
        public ?string $location = null,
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
        #[Assert\All(constraints: [new Assert\Positive()])]
        public array $beneficiaryIds = [],
        #[Assert\Valid]
        #[Assert\Count(max: 500)]
        public array $beneficiaries = [],
    ) {
    }
}
