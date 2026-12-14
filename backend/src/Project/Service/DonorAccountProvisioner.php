<?php

namespace App\Project\Service;

use App\Identity\Entity\Role;
use App\Identity\Repository\UserRepository;
use App\Identity\Service\UserManager;
use App\Project\Entity\Donor;

/**
 * Crée automatiquement le compte d'un bailleur, avec un mot de passe temporaire
 * envoyé par email, lorsqu'il est rattaché à un projet (§ 4.8).
 */
final readonly class DonorAccountProvisioner
{
    public function __construct(
        private UserManager $userManager,
        private UserRepository $users,
    ) {
    }

    public function ensureAccount(Donor $donor): void
    {
        if (null !== $donor->getUser() || null === $donor->getEmail()) {
            return;
        }

        $existing = $this->users->findOneByEmail($donor->getEmail());
        if ($existing) {
            if (Role::Donor === $existing->getRole()) {
                $donor->setUser($existing);
            }

            return;
        }

        [$firstName, $lastName] = self::splitName($donor->getContactName() ?? $donor->getName());
        $user = $this->userManager->create($firstName, $lastName, $donor->getEmail(), Role::Donor, $donor->getPhone());
        $donor->setUser($user);
    }

    /** @return array{string, string} */
    private static function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [$name];

        return [$parts[0], $parts[1] ?? ''];
    }
}
