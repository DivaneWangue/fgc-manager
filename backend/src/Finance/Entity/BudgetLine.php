<?php

namespace App\Finance\Entity;

use App\Finance\Repository\BudgetLineRepository;
use App\Project\Entity\Project;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne budgétaire d'un projet. Le montant réalisé et l'écart ne sont pas
 * stockés : ils sont calculés à partir des dépenses validées (§ 4.3).
 */
#[ORM\Entity(repositoryClass: BudgetLineRepository::class)]
#[ORM\UniqueConstraint(columns: ['project_id', 'category'])]
class BudgetLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Project $project,
        #[ORM\Column(length: 150)]
        private string $category,
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $plannedAmount,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): Project
    {
        return $this->project;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function getPlannedAmount(): string
    {
        return $this->plannedAmount;
    }

    public function setPlannedAmount(string $plannedAmount): void
    {
        $this->plannedAmount = $plannedAmount;
    }
}
