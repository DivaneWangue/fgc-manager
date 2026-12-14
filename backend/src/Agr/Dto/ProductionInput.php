<?php

namespace App\Agr\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ProductionInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Positive]
        public ?int $productId = null,
        #[Assert\NotBlank]
        #[Assert\Date]
        public ?string $date = null,
        #[Assert\NotBlank]
        #[Assert\Type('numeric')]
        #[Assert\Positive]
        public int|float|string|null $quantity = null,
        #[Assert\NotBlank]
        #[Assert\Length(max: 150)]
        public ?string $zone = null,
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $productionCost = null,
    ) {
    }
}
