<?php

namespace App\Shared\Sync\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SyncProductionInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $clientId = '',
        #[Assert\NotBlank]
        #[Assert\Positive]
        public int $productId = 0,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $date = '',
        #[Assert\NotBlank]
        #[Assert\Type('numeric')]
        #[Assert\Positive]
        public int|float|string $quantity = 0,
        #[Assert\NotBlank]
        #[Assert\Length(max: 150)]
        public string $zone = '',
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $productionCost = null,
    ) {
    }
}
