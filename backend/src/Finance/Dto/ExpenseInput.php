<?php

namespace App\Finance\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ExpenseInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Positive]
        public ?int $projectId = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Positive]
        public ?int $budgetLineId = null,
        #[Assert\Positive]
        public ?int $activityId = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 255)]
        public ?string $label = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Type('numeric')]
        #[Assert\Positive]
        public int|float|string|null $amount = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Date]
        public ?string $date = null,
        #[Assert\Length(max: 100)]
        public ?string $category = null,
    ) {
    }
}
