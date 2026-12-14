<?php

namespace App\Agr\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class StockAdjustmentInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $quantity = null,
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $alertThreshold = null,
    ) {
    }
}
