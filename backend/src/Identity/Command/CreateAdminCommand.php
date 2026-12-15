<?php

namespace App\Identity\Command;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Crée le premier compte Administrateur d'une nouvelle installation.
 * Le mot de passe est demandé de façon masquée, ou lu dans la variable
 * d'environnement ADMIN_PASSWORD (hébergeurs sans terminal, comme Render gratuit).
 */
#[AsCommand(name: 'app:create-admin', description: 'Crée un compte administrateur')]
final readonly class CreateAdminCommand
{
    public function __construct(
        private UserRepository $users,
        private UserPasswordHasherInterface $hasher,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Adresse email')] string $email,
        #[Argument('Prénom')] string $firstName,
        #[Argument('Nom')] string $lastName,
        #[Option('Ne rien faire, sans erreur, si le compte existe déjà')] bool $ifMissing = false,
    ): int {
        if ($this->users->findOneByEmail($email)) {
            if ($ifMissing) {
                $io->note("Le compte $email existe déjà : rien à faire.");

                return Command::SUCCESS;
            }
            $io->error("Un compte existe déjà pour $email.");

            return Command::FAILURE;
        }

        $validate = static function (?string $value): string {
            if (mb_strlen((string) $value) < 10) {
                throw new \RuntimeException('Le mot de passe doit contenir au moins 10 caractères.');
            }

            return (string) $value;
        };
        $fromEnv = getenv('ADMIN_PASSWORD');
        $password = false !== $fromEnv && '' !== $fromEnv
            ? $validate($fromEnv)
            : $validate($io->askHidden('Mot de passe (10 caractères minimum)', $validate));

        $user = new User($firstName, $lastName, $email, Role::Admin);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success("Administrateur $email créé.");

        return Command::SUCCESS;
    }
}
