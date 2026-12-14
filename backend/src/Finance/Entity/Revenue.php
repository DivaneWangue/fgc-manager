<?php

namespace App\Finance\Entity;

use App\Finance\Repository\RevenueRepository;
use App\Identity\Entity\User;
use App\Project\Entity\Project;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Recette d'un projet : tranche de financement, vente AGR ou autre.
 */
#[ORM\Entity(repositoryClass: RevenueRepository::class)]
#[ORM\Index(columns: ['date'])]
class Revenue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 3)]
    private string $currency = 'XAF';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Project $project,
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $amount,
        /** Origine : « Tranche 2 — Green Climate Fund », « Coopérative Mbankomo »… */
        #[ORM\Column(length: 255)]
        private string $source,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $date,
        #[ORM\Column(length: 20, enumType: RevenueType::class)]
        private RevenueType $type,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $recordedBy,
    ) {
        $this->currency = $project->getCurrency();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): Project
    {
        return $this->project;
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

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(string $source): void
    {
        $this->source = $source;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(\DateTimeImmutable $date): void
    {
        $this->date = $date;
    }

    public function getType(): RevenueType
    {
        return $this->type;
    }

    public function setType(RevenueType $type): void
    {
        $this->type = $type;
    }

    public function getRecordedBy(): ?User
    {
        return $this->recordedBy;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
