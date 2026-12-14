<?php

namespace App\Project\Entity;

use App\Project\Repository\IndicatorRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Indicateur d'impact d'un projet (ex. hectares reboisés, tonnes de CO2 évitées).
 */
#[ORM\Entity(repositoryClass: IndicatorRepository::class)]
class Indicator
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $targetValue = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $achievedValue = '0.00';

    /** Période de mesure, ex. « 2026 » ou « 2026-T2 ». */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $period = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Project $project,
        #[ORM\Column(length: 20, enumType: IndicatorType::class)]
        private IndicatorType $type,
        #[ORM\Column(length: 200)]
        private string $name,
        #[ORM\Column(length: 30)]
        private string $unit,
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

    public function getType(): IndicatorType
    {
        return $this->type;
    }

    public function setType(IndicatorType $type): void
    {
        $this->type = $type;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function setUnit(string $unit): void
    {
        $this->unit = $unit;
    }

    public function getTargetValue(): string
    {
        return $this->targetValue;
    }

    public function setTargetValue(string $targetValue): void
    {
        $this->targetValue = $targetValue;
    }

    public function getAchievedValue(): string
    {
        return $this->achievedValue;
    }

    public function setAchievedValue(string $achievedValue): void
    {
        $this->achievedValue = $achievedValue;
    }

    public function getPeriod(): ?string
    {
        return $this->period;
    }

    public function setPeriod(?string $period): void
    {
        $this->period = $period;
    }
}
