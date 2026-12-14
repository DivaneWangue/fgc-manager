<?php

namespace App\Finance\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class BudgetLineInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 150)]
        public ?string $category = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $plannedAmount = null,
    ) {
    }
}
