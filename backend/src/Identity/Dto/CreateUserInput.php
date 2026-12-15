<?php

namespace App\Identity\Dto;

use App\Identity\Entity\Role;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateUserInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $firstName = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $lastName = '',
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public string $email = '',
        #[Assert\NotNull]
        public ?Role $role = null,
        #[Assert\Length(max: 30)]
        public ?string $phone = null,
        #[Assert\Length(max: 100)]
        public ?string $region = null,
        #[Assert\Choice(choices: ['fr', 'en'])]
        public string $locale = 'fr',
        /** Photo de profil en data URL (JPEG, PNG ou WebP), facultative. */
        #[Assert\Length(max: 700000, maxMessage: 'user.avatar_too_large')]
        #[Assert\Regex(pattern: '#^(data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+)?$#', message: 'user.avatar_invalid')]
        public ?string $avatar = null,
    ) {
    }
}
