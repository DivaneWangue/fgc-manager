<?php

namespace App\Shared\Sync\Entity;

use App\Identity\Entity\User;
use App\Shared\Sync\Repository\SyncConflictRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Conflit de synchronisation (§ 4.7) : un enregistrement a été modifié en ligne
 * et hors connexion. Les deux versions sont conservées jusqu'à l'arbitrage
 * de l'Administrateur.
 */
#[ORM\Entity(repositoryClass: SyncConflictRepository::class)]
class SyncConflict
{
    public const string OPEN = 'open';
    public const string KEPT_SERVER = 'kept_server';
    public const string KEPT_CLIENT = 'kept_client';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $status = self::OPEN;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $resolvedBy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $serverData
     * @param array<string, mixed> $clientData
     */
    public function __construct(
        #[ORM\Column(length: 30)]
        private string $entityType,
        #[ORM\Column]
        private int $entityId,
        #[ORM\Column(type: Types::JSON)]
        private array $serverData,
        #[ORM\Column(type: Types::JSON)]
        private array $clientData,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $submittedBy,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): int
    {
        return $this->entityId;
    }

    /** @return array<string, mixed> */
    public function getServerData(): array
    {
        return $this->serverData;
    }

    /** @return array<string, mixed> */
    public function getClientData(): array
    {
        return $this->clientData;
    }

    public function getSubmittedBy(): ?User
    {
        return $this->submittedBy;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isOpen(): bool
    {
        return self::OPEN === $this->status;
    }

    public function resolve(string $status, User $by): void
    {
        $this->status = $status;
        $this->resolvedBy = $by;
        $this->resolvedAt = new \DateTimeImmutable();
    }

    public function getResolvedBy(): ?User
    {
        return $this->resolvedBy;
    }

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
