<?php

namespace App\Identity\Service;

use App\Identity\Entity\ApiToken;
use App\Identity\Entity\Role;
use App\Identity\Entity\TwoFactorChallenge;
use App\Identity\Entity\User;
use App\Identity\Repository\ApiTokenRepository;
use App\Identity\Repository\TwoFactorChallengeRepository;
use App\Identity\Repository\UserRepository;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Connexion, double authentification par email et émission des jetons d'accès.
 */
final readonly class AuthService
{
    public function __construct(
        private UserRepository $users,
        private ApiTokenRepository $tokens,
        private TwoFactorChallengeRepository $challenges,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager,
        private AccountMailer $accountMailer,
        private AuditLogger $auditLogger,
        #[Target('login')]
        private RateLimiterFactoryInterface $loginLimiter,
        #[Target('two_factor')]
        private RateLimiterFactoryInterface $twoFactorLimiter,
        private bool $twoFactorEnabled,
        private int $tokenTtlHours,
    ) {
    }

    /**
     * @return array{token: string, expiresAt: \DateTimeImmutable, user: User}|array{twoFactorRequired: true, challengeId: string}
     */
    public function login(string $email, #[\SensitiveParameter] string $password, ?string $clientIp): array
    {
        $limiter = $this->loginLimiter->create(mb_strtolower($email).'|'.$clientIp);
        if (!$limiter->consume()->isAccepted()) {
            throw new BusinessRuleException('auth.too_many_attempts', [], 429);
        }

        $user = $this->users->findOneByEmail($email);
        if (null === $user || !$this->passwordHasher->isPasswordValid($user, $password)) {
            throw new BusinessRuleException('auth.invalid_credentials', [], 401);
        }
        if (!$user->isActive()) {
            throw new BusinessRuleException('auth.account_disabled', [], 403);
        }
        $limiter->reset();

        if ($this->twoFactorEnabled && $user->getRole()->requiresTwoFactor()) {
            return ['twoFactorRequired' => true, 'challengeId' => $this->startChallenge($user)];
        }

        return $this->completeLogin($user);
    }

    /**
     * @return array{token: string, expiresAt: \DateTimeImmutable, user: User}
     */
    public function verifyTwoFactor(string $challengeId, #[\SensitiveParameter] string $code): array
    {
        if (!Uuid::isValid($challengeId)) {
            throw new BusinessRuleException('auth.invalid_code', [], 401);
        }
        if (!$this->twoFactorLimiter->create($challengeId)->consume()->isAccepted()) {
            throw new BusinessRuleException('auth.too_many_attempts', [], 429);
        }

        $challenge = $this->challenges->find(Uuid::fromString($challengeId));
        if (null === $challenge || !$challenge->isUsable()) {
            throw new BusinessRuleException('auth.invalid_code', [], 401);
        }

        $valid = $challenge->verify($code);
        $this->entityManager->flush();

        if (!$valid) {
            throw new BusinessRuleException('auth.invalid_code', [], 401);
        }

        return $this->completeLogin($challenge->getUser());
    }

    public function logout(string $plainToken): void
    {
        $token = $this->tokens->findOneByPlainToken($plainToken);
        if ($token) {
            $this->entityManager->remove($token);
            $this->entityManager->flush();
        }
    }

    public function changePassword(User $user, #[\SensitiveParameter] string $currentPassword, #[\SensitiveParameter] string $newPassword, string $currentPlainToken): void
    {
        if (!$this->passwordHasher->isPasswordValid($user, $currentPassword)) {
            throw new BusinessRuleException('auth.invalid_current_password');
        }
        if ($currentPassword === $newPassword) {
            throw new BusinessRuleException('auth.password_unchanged');
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $newPassword));
        $this->auditLogger->log('user.password_changed', $user);

        // Les autres sessions sont fermées, la session courante reste ouverte
        $current = $this->tokens->findOneByPlainToken($currentPlainToken);
        foreach ($this->tokens->findBy(['user' => $user]) as $token) {
            if ($token !== $current) {
                $this->entityManager->remove($token);
            }
        }
        $this->entityManager->flush();
    }

    /**
     * @return array{token: string, expiresAt: \DateTimeImmutable, user: User}
     */
    private function completeLogin(User $user): array
    {
        $plainToken = bin2hex(random_bytes(32));
        $expiresAt = new \DateTimeImmutable(\sprintf('+%d hours', $this->tokenTtlHours));

        $this->entityManager->persist(new ApiToken($user, ApiToken::hash($plainToken), $expiresAt));
        $user->recordLogin();

        // Toute connexion est tracée ; celles des bailleurs sont exigées par le § 4.6
        $this->auditLogger->log(Role::Donor === $user->getRole() ? 'auth.donor_login' : 'auth.login', $user, actor: $user);
        $this->entityManager->flush();

        return ['token' => $plainToken, 'expiresAt' => $expiresAt, 'user' => $user];
    }

    private function startChallenge(User $user): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', \STR_PAD_LEFT);
        $challenge = new TwoFactorChallenge($user, password_hash($code, \PASSWORD_DEFAULT), new \DateTimeImmutable('+10 minutes'));

        $this->entityManager->persist($challenge);
        $this->entityManager->flush();
        $this->accountMailer->sendTwoFactorCode($user, $code);

        return $challenge->getId()->toRfc4122();
    }
}
