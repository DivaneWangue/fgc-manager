<?php

namespace App\Identity\Dto;

use App\Identity\Entity\Role;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateUserInput
{
    public function __construct(
        #[Assert\Length(min: 1, max: 100)]
        public ?string $firstName = null,
        #[Assert\Length(min: 1, max: 100)]
        public ?string $lastName = null,
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public ?string $email = null,
        public ?Role $role = null,
        #[Assert\Length(max: 30)]
        public ?string $phone = null,
        #[Assert\Length(max: 100)]
        public ?string $region = null,
        public ?bool $active = null,
        /** Photo de profil en data URL ; chaîne vide pour la retirer. */
        #[Assert\Length(max: 700000, maxMessage: 'user.avatar_too_large')]
        #[Assert\Regex(pattern: '#^(data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+)?$#', message: 'user.avatar_invalid')]
        public ?string $avatar = null,
    ) {
    }
}
