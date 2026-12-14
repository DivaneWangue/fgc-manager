<?php

namespace App\Reporting\Entity;

use App\Identity\Entity\User;
use App\Project\Entity\Project;
use App\Reporting\Repository\ReportRepository;
use App\Shared\Attachment\Entity\Attachment;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Rapport PDF d'un projet, ou consolidé si aucun projet n'est indiqué.
 * Seuls les rapports validés sont visibles des bailleurs (§ 4.6).
 */
#[ORM\Entity(repositoryClass: ReportRepository::class)]
class Report
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, enumType: ReportStatus::class)]
    private ReportStatus $status = ReportStatus::Generating;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Attachment $file = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $generatedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $validatedBy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 255)]
        private string $title,
        #[ORM\Column(length: 20, enumType: ReportType::class)]
        private ReportType $type,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private ?Project $project,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $periodStart,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $periodEnd,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $generatedBy,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getType(): ReportType
    {
        return $this->type;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function getPeriodStart(): \DateTimeImmutable
    {
        return $this->periodStart;
    }

    public function getPeriodEnd(): \DateTimeImmutable
    {
        return $this->periodEnd;
    }

    public function getStatus(): ReportStatus
    {
        return $this->status;
    }

    public function getFile(): ?Attachment
    {
        return $this->file;
    }

    public function markGenerated(Attachment $file): void
    {
        $this->file = $file;
        $this->generatedAt = new \DateTimeImmutable();
        $this->status = ReportStatus::Draft;
    }

    public function markFailed(): void
    {
        $this->status = ReportStatus::Failed;
    }

    public function restartGeneration(): void
    {
        $this->status = ReportStatus::Generating;
        $this->validatedBy = null;
        $this->validatedAt = null;
    }

    public function validate(User $by): void
    {
        $this->status = ReportStatus::Validated;
        $this->validatedBy = $by;
        $this->validatedAt = new \DateTimeImmutable();
    }

    public function getGeneratedBy(): ?User
    {
        return $this->generatedBy;
    }

    public function getGeneratedAt(): ?\DateTimeImmutable
    {
        return $this->generatedAt;
    }

    public function getValidatedBy(): ?User
    {
        return $this->validatedBy;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
