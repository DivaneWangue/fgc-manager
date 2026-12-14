<?php

namespace App\Identity\Security;

use App\Identity\Repository\ApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Authentifie chaque requête à partir de l'en-tête « Authorization: Bearer <jeton> ».
 */
final readonly class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private ApiTokenRepository $tokens,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->tokens->findOneByPlainToken($accessToken);

        if (null === $token || $token->isExpired()) {
            throw new BadCredentialsException('Invalid or expired token.');
        }

        // Mise à jour de « dernière utilisation » au plus une fois par minute
        if (null === $token->getLastUsedAt() || $token->getLastUsedAt() < new \DateTimeImmutable('-1 minute')) {
            $token->touch();
            $this->entityManager->flush();
        }

        $user = $token->getUser();

        return new UserBadge($user->getUserIdentifier(), static fn () => $user);
    }
}
