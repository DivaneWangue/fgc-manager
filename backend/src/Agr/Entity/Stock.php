<?php

namespace App\Agr\Entity;

use App\Agr\Repository\StockRepository;
use App\Shared\Http\Money;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Stock d'un produit AGR, mis à jour automatiquement par les productions
 * et les ventes (§ 4.4).
 */
#[ORM\Entity(repositoryClass: StockRepository::class)]
class Stock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $quantityAvailable = '0.00';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\OneToOne(inversedBy: 'stock')]
        #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
        private AgrProduct $product,
        /** En dessous de ce seuil, une alerte est envoyée (§ 4.4). */
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $alertThreshold = '0.00',
    ) {
        $this->updatedAt = new \DateTimeImmutable();
        $product->setStock($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): AgrProduct
    {
        return $this->product;
    }

    public function getQuantityAvailable(): string
    {
        return $this->quantityAvailable;
    }

    public function getAlertThreshold(): string
    {
        return $this->alertThreshold;
    }

    public function setAlertThreshold(string $alertThreshold): void
    {
        $this->alertThreshold = $alertThreshold;
    }

    public function isBelowThreshold(): bool
    {
        return Money::compare($this->quantityAvailable, $this->alertThreshold) < 0;
    }

    public function increase(string $quantity): void
    {
        $this->quantityAvailable = Money::add($this->quantityAvailable, $quantity);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function decrease(string $quantity): void
    {
        $this->quantityAvailable = Money::sub($this->quantityAvailable, $quantity);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setQuantity(string $quantity): void
    {
        $this->quantityAvailable = $quantity;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
