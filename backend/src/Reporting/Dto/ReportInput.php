<?php

namespace App\Reporting\Dto;

use App\Reporting\Entity\ReportType;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReportInput
{
    public function __construct(
        #[Assert\NotNull]
        public ?ReportType $type = null,
        /** Absent pour un rapport consolidé. */
        #[Assert\Positive]
        public ?int $projectId = null,
        #[Assert\NotBlank]
        #[Assert\Date]
        public ?string $periodStart = null,
        #[Assert\NotBlank]
        #[Assert\Date]
        public ?string $periodEnd = null,
        #[Assert\Length(max: 255)]
        public ?string $title = null,
    ) {
    }
}
