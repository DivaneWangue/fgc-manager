<?php

namespace App\Activity\Dto;

use App\Activity\Entity\ActivityStatus;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ActivityInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 255)]
        public ?string $title = null,
        public ?string $description = null,
        #[Assert\Date]
        public ?string $plannedStartDate = null,
        #[Assert\Date]
        public ?string $plannedEndDate = null,
        #[Assert\Date]
        public ?string $actualStartDate = null,
        #[Assert\Date]
        public ?string $actualEndDate = null,
        public ?ActivityStatus $status = null,
        #[Assert\Positive]
        public ?int $responsibleId = null,
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $allocatedBudget = null,
        #[Assert\Range(min: 0, max: 100)]
        public ?int $progress = null,
    ) {
    }
}
