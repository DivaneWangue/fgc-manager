<?php

namespace App\Identity\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateProfileInput
{
    public function __construct(
        #[Assert\Length(min: 1, max: 100)]
        public ?string $firstName = null,
        #[Assert\Length(min: 1, max: 100)]
        public ?string $lastName = null,
        #[Assert\Length(max: 30)]
        public ?string $phone = null,
        #[Assert\Choice(choices: ['fr', 'en'])]
        public ?string $locale = null,
    ) {
    }
}
