<?php

namespace App\Identity\Controller;

use App\Identity\Dto\ChangePasswordInput;
use App\Identity\Dto\LoginInput;
use App\Identity\Dto\TwoFactorInput;
use App\Identity\Dto\UpdateProfileInput;
use App\Identity\Dto\UserView;
use App\Identity\Service\AuthService;
use App\Shared\Http\ApiController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/auth', name: 'api_auth_')]
final class AuthController extends ApiController
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    /**
     * Connexion. Pour un Administrateur ou un Financier, renvoie d'abord
     * un identifiant de vérification : le code est envoyé par email.
     */
    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(#[MapRequestPayload] LoginInput $input, Request $request): JsonResponse
    {
        $result = $this->authService->login($input->email, $input->password, $request->getClientIp());

        return $this->json(isset($result['token']) ? self::session($result) : $result);
    }

    #[Route('/2fa/verify', name: 'two_factor_verify', methods: ['POST'])]
    public function verifyTwoFactor(#[MapRequestPayload] TwoFactorInput $input): JsonResponse
    {
        return $this->json(self::session($this->authService->verifyTwoFactor($input->challengeId, $input->code)));
    }

    #[Route('/logout', name: 'logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout(self::bearer($request));

        return $this->noContent();
    }

    #[Route('/me', name: 'me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        return $this->json(UserView::from($this->currentUser()));
    }

    #[Route('/me', name: 'update_profile', methods: ['PATCH'])]
    public function updateProfile(#[MapRequestPayload] UpdateProfileInput $input, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->currentUser();
        $user->rename($input->firstName ?? $user->getFirstName(), $input->lastName ?? $user->getLastName());
        if (null !== $input->phone) {
            $user->setPhone($input->phone ?: null);
        }
        if (null !== $input->locale) {
            $user->setLocale($input->locale);
        }
        $entityManager->flush();

        return $this->json(UserView::from($user));
    }

    #[Route('/password', name: 'change_password', methods: ['POST'])]
    public function changePassword(#[MapRequestPayload] ChangePasswordInput $input, Request $request): JsonResponse
    {
        $this->authService->changePassword($this->currentUser(), $input->currentPassword, $input->newPassword, self::bearer($request));

        return $this->noContent();
    }

    /**
     * @param array{token: string, expiresAt: \DateTimeImmutable, user: \App\Identity\Entity\User} $result
     *
     * @return array<string, mixed>
     */
    private static function session(array $result): array
    {
        return [
            'token' => $result['token'],
            'expiresAt' => $result['expiresAt']->format(\DATE_ATOM),
            'user' => UserView::from($result['user']),
        ];
    }

    private static function bearer(Request $request): string
    {
        return trim(substr((string) $request->headers->get('Authorization'), 7));
    }
}
