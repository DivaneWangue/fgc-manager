<?php

namespace App\Project\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Création et modification d'un projet. Le code projet n'est pas modifiable (§ 4.1).
 * En modification, seuls les champs envoyés sont pris en compte.
 */
final readonly class ProjectInput
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 255)]
        public ?string $title = null,
        public ?string $description = null,
        public ?string $objectives = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Date]
        public ?string $startDate = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Date]
        public ?string $endDate = null,
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Type('numeric')]
        #[Assert\PositiveOrZero]
        public int|float|string|null $totalBudget = null,
        #[Assert\Regex('/^[A-Z]{3}$/')]
        public ?string $currency = null,
        #[Assert\Length(max: 100)]
        public ?string $region = null,
        #[Assert\Positive]
        public ?int $donorId = null,
        #[Assert\Positive]
        public ?int $strategicAxisId = null,
        #[Assert\Positive]
        public ?int $managerId = null,
    ) {
    }
}
