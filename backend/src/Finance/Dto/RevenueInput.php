<?php

namespace App\Finance\Dto;

use App\Finance\Entity\RevenueType;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RevenueInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Positive]
        public ?int $projectId = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Type('numeric')]
        #[Assert\Positive]
        public int|float|string|null $amount = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 255)]
        public ?string $source = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Date]
        public ?string $date = null,
        #[Assert\NotNull(groups: ['create'])]
        public ?RevenueType $type = null,
    ) {
    }
}
