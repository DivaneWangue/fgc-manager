<?php

namespace App\Identity\Entity;

use App\Identity\Repository\TwoFactorChallengeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Code de vérification envoyé par email lors de la connexion d'un compte
 * Administrateur ou Financier (§ 4.8).
 */
#[ORM\Entity(repositoryClass: TwoFactorChallengeRepository::class)]
class TwoFactorChallenge
{
    public const MAX_ATTEMPTS = 5;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column]
    private int $attempts = 0;

    #[ORM\Column]
    private bool $consumed = false;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column(length: 255)]
        private string $codeHash,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $expiresAt,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function isUsable(): bool
    {
        return !$this->consumed
            && $this->attempts < self::MAX_ATTEMPTS
            && $this->expiresAt > new \DateTimeImmutable();
    }

    public function verify(string $code): bool
    {
        ++$this->attempts;
        if (!password_verify($code, $this->codeHash)) {
            return false;
        }
        $this->consumed = true;

        return true;
    }
}
