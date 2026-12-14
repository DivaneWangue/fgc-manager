<?php

namespace App\Finance\Entity;

use App\Activity\Entity\Activity;
use App\Finance\Repository\ExpenseRepository;
use App\Identity\Entity\User;
use App\Project\Entity\Project;
use App\Shared\Attachment\Entity\Attachment;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Dépense : brouillon → soumise → validée ou rejetée (§ 4.3).
 * Le statut est piloté par le composant Workflow : ne pas le modifier directement.
 */
#[ORM\Entity(repositoryClass: ExpenseRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['date'])]
class Expense
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Activity $activity = null;

    #[ORM\Column(length: 3)]
    private string $currency = 'XAF';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $category = null;

    #[ORM\Column(length: 20)]
    private string $status = 'draft';

    /** Justificatif (facture, décharge scannée), obligatoire avant soumission. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Attachment $receipt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $validatedBy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $submittedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $rejectionReason = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Project $project,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private BudgetLine $budgetLine,
        #[ORM\Column(length: 255)]
        private string $label,
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $amount,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $date,
        /** Saisie par. */
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $createdBy,
    ) {
        $this->currency = $project->getCurrency();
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

    public function getBudgetLine(): BudgetLine
    {
        return $this->budgetLine;
    }

    public function setBudgetLine(BudgetLine $budgetLine): void
    {
        $this->budgetLine = $budgetLine;
    }

    public function getActivity(): ?Activity
    {
        return $this->activity;
    }

    public function setActivity(?Activity $activity): void
    {
        $this->activity = $activity;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): void
    {
        $this->amount = $amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): void
    {
        $this->category = $category;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(\DateTimeImmutable $date): void
    {
        $this->date = $date;
    }

    /** Utilisé par le marking store du workflow. */
    public function getStatus(): string
    {
        return $this->status;
    }

    /** Utilisé par le marking store du workflow. */
    public function setStatus(string $status, array $context = []): void
    {
        $this->status = $status;
    }

    public function getState(): ExpenseStatus
    {
        return ExpenseStatus::from($this->status);
    }

    public function isEditable(): bool
    {
        return \in_array($this->getState(), [ExpenseStatus::Draft, ExpenseStatus::Rejected], true);
    }

    public function getReceipt(): ?Attachment
    {
        return $this->receipt;
    }

    public function setReceipt(?Attachment $receipt): void
    {
        $this->receipt = $receipt;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function getValidatedBy(): ?User
    {
        return $this->validatedBy;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function markSubmitted(): void
    {
        $this->submittedAt = new \DateTimeImmutable();
        $this->rejectionReason = null;
    }

    public function getSubmittedAt(): ?\DateTimeImmutable
    {
        return $this->submittedAt;
    }

    /** Enregistre la décision du financier (validation ou rejet). */
    public function recordDecision(User $decidedBy, ?string $rejectionReason = null): void
    {
        $this->validatedBy = $decidedBy;
        $this->validatedAt = new \DateTimeImmutable();
        $this->rejectionReason = $rejectionReason;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
