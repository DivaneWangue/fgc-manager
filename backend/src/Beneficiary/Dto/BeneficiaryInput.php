<?php

namespace App\Beneficiary\Dto;

use App\Beneficiary\Entity\AgeRange;
use App\Beneficiary\Entity\BeneficiaryCategory;
use App\Beneficiary\Entity\Gender;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un bénéficiaire doit pouvoir être identifié : téléphone ou village obligatoire.
 */
#[Assert\Expression(
    'this.phone or this.village',
    message: 'beneficiary.identification_required',
    groups: ['create'],
)]
final readonly class BeneficiaryInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 100)]
        public ?string $lastName = null,
        #[Assert\Length(max: 100)]
        public ?string $firstName = null,
        public ?Gender $gender = null,
        #[Assert\Date]
        #[Assert\LessThanOrEqual('today')]
        public ?string $birthDate = null,
        public ?AgeRange $ageRange = null,
        #[Assert\Length(max: 100)]
        public ?string $region = null,
        #[Assert\Length(max: 150)]
        public ?string $village = null,
        #[Assert\Length(max: 30)]
        #[Assert\Regex('/^[+\d\s().-]*$/')]
        public ?string $phone = null,
        public ?BeneficiaryCategory $category = null,
    ) {
    }
}
