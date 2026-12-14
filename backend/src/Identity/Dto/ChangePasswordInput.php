<?php

namespace App\Identity\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChangePasswordInput
{
    public function __construct(
        #[Assert\NotBlank]
        public string $currentPassword = '',
        #[Assert\NotBlank]
        #[Assert\Length(min: 10, max: 4096)]
        public string $newPassword = '',
    ) {
    }
}
