<?php

namespace App\Finance\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RejectInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 2000)]
        public string $reason = '',
    ) {
    }
}
