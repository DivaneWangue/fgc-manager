<?php

namespace App\Agr\Entity;

use App\Agr\Repository\AgrProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Produit d'une activité génératrice de revenus. Générique (§ 5 Évolutivité) :
 * BioFerNa n'est qu'un produit parmi d'autres.
 */
#[ORM\Entity(repositoryClass: AgrProductRepository::class)]
class AgrProduct
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $category = null;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\OneToOne(mappedBy: 'product', cascade: ['persist'])]
    private ?Stock $stock = null;

    public function __construct(
        #[ORM\Column(length: 150, unique: true)]
        private string $name,
        /** Unité de mesure : L, kg, sacs… */
        #[ORM\Column(length: 20)]
        private string $unit,
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $standardUnitPrice,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStandardUnitPrice(): string
    {
        return $this->standardUnitPrice;
    }

    public function setStandardUnitPrice(string $standardUnitPrice): void
    {
        $this->standardUnitPrice = $standardUnitPrice;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): void
    {
        $this->category = $category;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getStock(): ?Stock
    {
        return $this->stock;
    }

    public function setStock(Stock $stock): void
    {
        $this->stock = $stock;
    }
}
