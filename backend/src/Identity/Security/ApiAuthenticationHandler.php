<?php

namespace App\Identity\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Réponse JSON 401 quand le jeton est absent, invalide ou expiré.
 */
final readonly class ApiAuthenticationHandler implements AuthenticationEntryPointInterface, AuthenticationFailureHandlerInterface
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->respond($request, 'error.unauthenticated');
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $code = 'auth.account_disabled' === $exception->getMessageKey() ? 'auth.account_disabled' : 'auth.invalid_token';

        return $this->respond($request, $code);
    }

    private function respond(Request $request, string $code): JsonResponse
    {
        $locale = $request->getPreferredLanguage(['fr', 'en']) ?? 'fr';

        return new JsonResponse(
            ['error' => ['code' => $code, 'message' => $this->translator->trans($code, [], 'messages', $locale)]],
            401,
            ['WWW-Authenticate' => 'Bearer'],
        );
    }
}
