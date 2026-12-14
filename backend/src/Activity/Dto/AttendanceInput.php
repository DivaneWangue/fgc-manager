<?php

namespace App\Activity\Dto;

use App\Beneficiary\Dto\BeneficiaryInput;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class AttendanceInput
{
    /**
     * @param list<int>              $beneficiaryIds
     * @param list<BeneficiaryInput> $beneficiaries
     */
    public function __construct(
        #[Assert\All(constraints: [new Assert\Positive()])]
        public array $beneficiaryIds = [],
        #[Assert\Valid]
        #[Assert\Count(max: 500)]
        public array $beneficiaries = [],
    ) {
    }
}
