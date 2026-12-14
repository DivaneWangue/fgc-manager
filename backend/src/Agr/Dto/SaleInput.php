<?php

namespace App\Agr\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaleInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Positive]
        public ?int $productId = null,
        #[Assert\NotBlank]
        #[Assert\Type('numeric')]
        #[Assert\Positive]
        public int|float|string|null $quantity = null,
        /** Si absent, le prix standard du produit est appliqué. */
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $unitPrice = null,
        #[Assert\NotBlank]
        #[Assert\Date]
        public ?string $date = null,
        #[Assert\Length(max: 200)]
        public ?string $customer = null,
        #[Assert\NotBlank]
        #[Assert\Length(max: 150)]
        public ?string $zone = null,
    ) {
    }
}
