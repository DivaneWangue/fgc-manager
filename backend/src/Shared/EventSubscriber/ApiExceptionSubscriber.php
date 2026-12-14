<?php

namespace App\Shared\EventSubscriber;

use App\Shared\Exception\BusinessRuleException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Transforme toute erreur de l'API en JSON :
 * { "error": { "code": "...", "message": "...", "violations": [...] } }
 * Le message est traduit dans la langue de l'utilisateur.
 */
// Priorité > 0 : s'exécute avant la journalisation de Symfony, pour ne pas
// enregistrer comme « critiques » les refus attendus (règles métier, droits).
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final readonly class ApiExceptionSubscriber
{
    public function __construct(
        private TranslatorInterface $translator,
        private LoggerInterface $logger,
        private Security $security,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        $violations = [];

        if ($exception instanceof BusinessRuleException) {
            $status = $exception->statusCode;
            $code = $exception->translationKey;
            $message = $this->translator->trans($code, $exception->parameters);
        } elseif ($exception->getPrevious() instanceof ValidationFailedException) {
            // Erreurs de validation de #[MapRequestPayload] / #[MapQueryString]
            $status = 422;
            $code = 'error.validation';
            $message = $this->translator->trans($code);
            foreach ($exception->getPrevious()->getViolations() as $violation) {
                $violations[] = ['field' => $violation->getPropertyPath(), 'message' => $violation->getMessage()];
            }
        } elseif (($exception instanceof AccessDeniedException || $exception->getPrevious() instanceof AccessDeniedException) && null === $this->security->getUser()) {
            // Accès refusé faute d'être connecté : 401 et non 403
            $status = 401;
            $code = 'error.unauthenticated';
            $message = $this->translator->trans($code);
        } elseif ($exception instanceof AccessDeniedException || ($exception instanceof HttpExceptionInterface && 403 === $exception->getStatusCode())) {
            $status = 403;
            $code = 'error.forbidden';
            $message = $this->translator->trans($code);
        } elseif ($exception instanceof AuthenticationException || ($exception instanceof HttpExceptionInterface && 401 === $exception->getStatusCode())) {
            $status = 401;
            $code = 'error.unauthenticated';
            $message = $this->translator->trans($code);
        } elseif ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $code = match ($status) {
                404 => 'error.not_found_generic',
                405 => 'error.method_not_allowed',
                415 => 'error.unsupported_format',
                default => 'error.bad_request',
            };
            $message = $this->translator->trans($code);
        } else {
            $status = 500;
            $code = 'error.internal';
            $message = $this->translator->trans($code);
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);
        }

        $body = ['error' => array_filter(
            ['code' => $code, 'message' => $message, 'violations' => $violations],
            static fn ($value) => [] !== $value,
        )];

        $event->setResponse(new JsonResponse($body, $status));
        if ($status < 500) {
            $event->stopPropagation();
        }
    }
}
