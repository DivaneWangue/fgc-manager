<?php

namespace App\Agr\Entity;

use App\Agr\Repository\ProductionRepository;
use App\Identity\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductionRepository::class)]
#[ORM\Index(columns: ['date'])]
class Production
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $productionCost = '0.00';

    /** Identifiant attribué hors connexion par l'application mobile. */
    #[ORM\Column(length: 36, unique: true, nullable: true)]
    private ?string $clientId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private AgrProduct $product,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $date,
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $quantity,
        #[ORM\Column(length: 150)]
        private string $zone,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $responsible,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): AgrProduct
    {
        return $this->product;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function getZone(): string
    {
        return $this->zone;
    }

    public function getResponsible(): ?User
    {
        return $this->responsible;
    }

    public function getProductionCost(): string
    {
        return $this->productionCost;
    }

    public function setProductionCost(string $productionCost): void
    {
        $this->productionCost = $productionCost;
    }

    public function getClientId(): ?string
    {
        return $this->clientId;
    }

    public function setClientId(?string $clientId): void
    {
        $this->clientId = $clientId;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
