<?php

namespace App\Shared\Attachment\Entity;

use App\Identity\Entity\User;
use App\Shared\Attachment\Repository\AttachmentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pièce jointe polymorphique (§ 3) : contrat, photo, justificatif, rapport PDF…
 * rattachée à un projet, une activité, une dépense, une session ou un rapport.
 */
#[ORM\Entity(repositoryClass: AttachmentRepository::class)]
#[ORM\Index(columns: ['entity_type', 'entity_id'])]
class Attachment
{
    public const array ENTITY_TYPES = ['project', 'activity', 'expense', 'session', 'report'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $uploadedAt;

    public function __construct(
        #[ORM\Column(length: 30)]
        private string $entityType,
        #[ORM\Column]
        private int $entityId,
        #[ORM\Column(length: 255)]
        private string $fileName,
        #[ORM\Column(length: 100)]
        private string $mimeType,
        #[ORM\Column]
        private int $size,
        /** Chemin dans le stockage (local aujourd'hui, compatible S3 demain). */
        #[ORM\Column(length: 255, unique: true)]
        private string $storageKey,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $uploadedBy,
    ) {
        $this->uploadedAt = new \DateTimeImmutable();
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

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getStorageKey(): string
    {
        return $this->storageKey;
    }

    public function getUploadedBy(): ?User
    {
        return $this->uploadedBy;
    }

    public function getUploadedAt(): \DateTimeImmutable
    {
        return $this->uploadedAt;
    }
}
