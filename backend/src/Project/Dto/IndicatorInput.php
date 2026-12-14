<?php

namespace App\Project\Dto;

use App\Project\Entity\IndicatorType;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class IndicatorInput
{
    public function __construct(
        #[Assert\NotNull(groups: ['create'])]
        public ?IndicatorType $type = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 200)]
        public ?string $name = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 30)]
        public ?string $unit = null,
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $targetValue = null,
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $achievedValue = null,
        #[Assert\Length(max: 20)]
        public ?string $period = null,
    ) {
    }
}
