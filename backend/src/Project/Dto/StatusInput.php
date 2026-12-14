<?php

namespace App\Project\Dto;

use App\Project\Entity\ProjectStatus;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class StatusInput
{
    public function __construct(
        #[Assert\NotNull]
        public ?ProjectStatus $status = null,
    ) {
    }
}
