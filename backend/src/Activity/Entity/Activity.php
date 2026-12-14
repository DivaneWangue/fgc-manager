<?php

namespace App\Activity\Entity;

use App\Activity\Repository\ActivityRepository;
use App\Identity\Entity\User;
use App\Project\Entity\Project;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ActivityRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Activity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $plannedStartDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $plannedEndDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $actualStartDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $actualEndDate = null;

    #[ORM\Column(length: 20, enumType: ActivityStatus::class)]
    private ActivityStatus $status = ActivityStatus::Planned;

    /** Responsable de l'activité, souvent un animateur terrain. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $responsible = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $allocatedBudget = '0.00';

    /** Taux d'avancement, de 0 à 100. */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $progress = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Project $project,
        #[ORM\Column(length: 255)]
        private string $title,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    #[ORM\PreUpdate]
    public function onUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): Project
    {
        return $this->project;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getPlannedStartDate(): ?\DateTimeImmutable
    {
        return $this->plannedStartDate;
    }

    public function getPlannedEndDate(): ?\DateTimeImmutable
    {
        return $this->plannedEndDate;
    }

    public function setPlannedDates(?\DateTimeImmutable $start, ?\DateTimeImmutable $end): void
    {
        $this->plannedStartDate = $start;
        $this->plannedEndDate = $end;
    }

    public function getActualStartDate(): ?\DateTimeImmutable
    {
        return $this->actualStartDate;
    }

    public function getActualEndDate(): ?\DateTimeImmutable
    {
        return $this->actualEndDate;
    }

    public function setActualDates(?\DateTimeImmutable $start, ?\DateTimeImmutable $end): void
    {
        $this->actualStartDate = $start;
        $this->actualEndDate = $end;
    }

    public function getStatus(): ActivityStatus
    {
        return $this->status;
    }

    public function setStatus(ActivityStatus $status): void
    {
        $this->status = $status;
    }

    public function getResponsible(): ?User
    {
        return $this->responsible;
    }

    public function setResponsible(?User $responsible): void
    {
        $this->responsible = $responsible;
    }

    public function getAllocatedBudget(): string
    {
        return $this->allocatedBudget;
    }

    public function setAllocatedBudget(string $allocatedBudget): void
    {
        $this->allocatedBudget = $allocatedBudget;
    }

    public function getProgress(): int
    {
        return $this->progress;
    }

    public function setProgress(int $progress): void
    {
        $this->progress = max(0, min(100, $progress));
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
