<?php

namespace App\Project\Dto;

use App\Project\Entity\DonorType;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class DonorInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 200)]
        public ?string $name = null,
        #[Assert\NotNull(groups: ['create'])]
        public ?DonorType $type = null,
        #[Assert\Length(max: 100)]
        public ?string $country = null,
        #[Assert\Length(max: 150)]
        public ?string $contactName = null,
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public ?string $email = null,
        #[Assert\Length(max: 30)]
        public ?string $phone = null,
    ) {
    }
}
