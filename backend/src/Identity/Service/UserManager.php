<?php

namespace App\Identity\Service;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Identity\Repository\ApiTokenRepository;
use App\Identity\Repository\UserRepository;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Création et administration des comptes (réservé à l'Administrateur, § 4.8).
 */
final readonly class UserManager
{
    public function __construct(
        private UserRepository $users,
        private ApiTokenRepository $tokens,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager,
        private AccountMailer $accountMailer,
        private AuditLogger $auditLogger,
    ) {
    }

    /**
     * Crée un compte avec un mot de passe temporaire envoyé par email.
     */
    public function create(string $firstName, string $lastName, string $email, Role $role, ?string $phone = null, ?string $region = null, string $locale = 'fr', ?string $avatar = null): User
    {
        if ($this->users->findOneByEmail($email)) {
            throw BusinessRuleException::conflict('user.email_taken', ['%email%' => $email]);
        }

        $user = new User($firstName, $lastName, $email, $role);
        $user->setPhone($phone);
        $user->setRegion($region);
        $user->setLocale($locale);
        $user->setAvatar($avatar);

        $temporaryPassword = self::generatePassword();
        $user->setPassword($this->passwordHasher->hashPassword($user, $temporaryPassword), temporary: true);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->auditLogger->log('user.created', $user, after: ['email' => $user->getEmail(), 'role' => $role->value]);
        $this->entityManager->flush();

        $this->accountMailer->sendTemporaryPassword($user, $temporaryPassword);

        return $user;
    }

    public function changeRole(User $user, Role $role, User $actor): void
    {
        if ($user === $actor && Role::Admin !== $role) {
            throw new BusinessRuleException('user.cannot_demote_self');
        }
        if ($user->getRole() === $role) {
            return;
        }

        $before = $user->getRole()->value;
        $user->setRole($role);
        $this->auditLogger->log('user.role_changed', $user, ['role' => $before], ['role' => $role->value]);
    }

    public function setActive(User $user, bool $active, User $actor): void
    {
        if ($user === $actor && !$active) {
            throw new BusinessRuleException('user.cannot_disable_self');
        }
        if ($user->isActive() === $active) {
            return;
        }

        $user->setActive($active);
        if (!$active) {
            $this->tokens->revokeAllFor($user);
        }
        $this->auditLogger->log($active ? 'user.enabled' : 'user.disabled', $user);
        $this->entityManager->flush();
    }

    /** Génère un nouveau mot de passe temporaire et l'envoie par email. */
    public function resetPassword(User $user): void
    {
        $temporaryPassword = self::generatePassword();
        $user->setPassword($this->passwordHasher->hashPassword($user, $temporaryPassword), temporary: true);
        $this->tokens->revokeAllFor($user);
        $this->auditLogger->log('user.password_reset', $user);
        $this->entityManager->flush();

        $this->accountMailer->sendTemporaryPassword($user, $temporaryPassword);
    }

    private static function generatePassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $password = '';
        for ($i = 0; $i < 12; ++$i) {
            $password .= $alphabet[random_int(0, \strlen($alphabet) - 1)];
        }

        return $password;
    }
}
