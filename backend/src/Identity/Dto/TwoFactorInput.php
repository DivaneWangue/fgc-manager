<?php

namespace App\Identity\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class TwoFactorInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $challengeId = '',
        #[Assert\NotBlank]
        #[Assert\Regex('/^\d{6}$/')]
        public string $code = '',
    ) {
    }
}
