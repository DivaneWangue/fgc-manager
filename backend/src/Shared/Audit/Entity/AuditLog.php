<?php

namespace App\Shared\Audit\Entity;

use App\Identity\Entity\User;
use App\Shared\Audit\Repository\AuditLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Journal d'audit des actions sensibles (§ 3, § 4.3, § 4.6, § 5).
 * Une entrée n'est jamais modifiée ni supprimée.
 */
#[ORM\Entity(repositoryClass: AuditLogRepository::class, readOnly: true)]
#[ORM\Index(columns: ['entity_type', 'entity_id'])]
#[ORM\Index(columns: ['created_at'])]
class AuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $user,
        #[ORM\Column(length: 80)]
        private string $action,
        #[ORM\Column(length: 50, nullable: true)]
        private ?string $entityType = null,
        #[ORM\Column(nullable: true)]
        private ?int $entityId = null,
        #[ORM\Column(type: Types::JSON, nullable: true)]
        private ?array $before = null,
        #[ORM\Column(type: Types::JSON, nullable: true)]
        private ?array $after = null,
        #[ORM\Column(length: 45, nullable: true)]
        private ?string $ipAddress = null,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getEntityType(): ?string
    {
        return $this->entityType;
    }

    public function getEntityId(): ?int
    {
        return $this->entityId;
    }

    /** @return array<string, mixed>|null */
    public function getBefore(): ?array
    {
        return $this->before;
    }

    /** @return array<string, mixed>|null */
    public function getAfter(): ?array
    {
        return $this->after;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
