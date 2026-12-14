<?php

namespace App\Agr\Entity;

use App\Agr\Repository\SaleRepository;
use App\Identity\Entity\User;
use App\Shared\Http\Money;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SaleRepository::class)]
#[ORM\Index(columns: ['date'])]
class Sale
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
    private string $totalAmount;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private AgrProduct $product,
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $quantity,
        #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 2)]
        private string $unitPrice,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $date,
        #[ORM\Column(length: 200, nullable: true)]
        private ?string $customer,
        #[ORM\Column(length: 150)]
        private string $zone,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $recordedBy,
    ) {
        $this->totalAmount = Money::mul($quantity, $unitPrice);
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

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function getUnitPrice(): string
    {
        return $this->unitPrice;
    }

    public function getTotalAmount(): string
    {
        return $this->totalAmount;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function getCustomer(): ?string
    {
        return $this->customer;
    }

    public function getZone(): string
    {
        return $this->zone;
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
