<?php

namespace App\Identity\Command;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Crée le premier compte Administrateur d'une nouvelle installation.
 * Le mot de passe est demandé de façon masquée.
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
    ): int {
        if ($this->users->findOneByEmail($email)) {
            $io->error("Un compte existe déjà pour $email.");

            return Command::FAILURE;
        }

        $password = (string) $io->askHidden('Mot de passe (10 caractères minimum)', static function (?string $value): string {
            if (mb_strlen((string) $value) < 10) {
                throw new \RuntimeException('Le mot de passe doit contenir au moins 10 caractères.');
            }

            return (string) $value;
        });

        $user = new User($firstName, $lastName, $email, Role::Admin);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success("Administrateur $email créé.");

        return Command::SUCCESS;
    }
}
