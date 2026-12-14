<?php

namespace App\Identity\Service;

use App\Identity\Entity\User;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Emails liés au compte : identifiants temporaires et code de double authentification.
 * Ils sont envoyés directement (et non stockés comme notifications) car ils
 * contiennent un secret.
 */
final readonly class AccountMailer
{
    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private string $frontendUrl,
    ) {
    }

    public function sendTemporaryPassword(User $user, #[\SensitiveParameter] string $password): void
    {
        $this->send($user, 'email.account_created.subject', 'email.account_created.body', [
            '%name%' => $user->getFirstName(),
            '%email%' => $user->getEmail(),
            '%password%' => $password,
            '%url%' => $this->frontendUrl,
        ]);
    }

    public function sendTwoFactorCode(User $user, #[\SensitiveParameter] string $code): void
    {
        $this->send($user, 'email.two_factor.subject', 'email.two_factor.body', [
            '%name%' => $user->getFirstName(),
            '%code%' => $code,
        ]);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function send(User $user, string $subjectKey, string $bodyKey, array $parameters): void
    {
        $locale = $user->getLocale();

        $this->mailer->send((new Email())
            ->to($user->getEmail())
            ->subject($this->translator->trans($subjectKey, $parameters, 'messages', $locale))
            ->text($this->translator->trans($bodyKey, $parameters, 'messages', $locale)));
    }
}
