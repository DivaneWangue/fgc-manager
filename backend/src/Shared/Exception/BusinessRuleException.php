<?php

namespace App\Shared\Exception;

/**
 * Violation d'une règle de gestion du cahier des charges.
 *
 * Le message est une clé de traduction (translations/messages.*.yaml),
 * traduite dans la langue de l'utilisateur par ApiExceptionSubscriber.
 */
class BusinessRuleException extends \RuntimeException
{
    /**
     * @param array<string, scalar> $parameters
     */
    public function __construct(
        public readonly string $translationKey,
        public readonly array $parameters = [],
        public readonly int $statusCode = 422,
    ) {
        parent::__construct($translationKey);
    }

    /**
     * @param array<string, scalar> $parameters
     */
    public static function conflict(string $translationKey, array $parameters = []): self
    {
        return new self($translationKey, $parameters, 409);
    }
}
