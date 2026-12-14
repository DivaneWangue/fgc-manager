<?php

namespace App\Agr\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ProductInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 150)]
        public ?string $name = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 20)]
        public ?string $unit = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $standardUnitPrice = null,
        #[Assert\Length(max: 100)]
        public ?string $category = null,
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $alertThreshold = null,
        public ?bool $active = null,
    ) {
    }
}
