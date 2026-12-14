<?php

namespace App\Project\Entity;

use App\Project\Repository\StrategicAxisRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Axe stratégique de FGC (les six axes du cahier des charges initial).
 */
#[ORM\Entity(repositoryClass: StrategicAxisRepository::class)]
class StrategicAxis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 200, unique: true)]
        private string $label,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }
}
