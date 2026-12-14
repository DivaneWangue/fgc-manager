<?php

namespace App\Activity\Entity;

use App\Activity\Repository\AttendanceRepository;
use App\Beneficiary\Entity\Beneficiary;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Présence d'un bénéficiaire à une session (table N..N du § 3).
 * Elle permet de compter chaque personne une seule fois dans les statistiques.
 */
#[ORM\Entity(repositoryClass: AttendanceRepository::class)]
#[ORM\UniqueConstraint(columns: ['session_id', 'beneficiary_id'])]
class Attendance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Session $session,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Beneficiary $beneficiary,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSession(): Session
    {
        return $this->session;
    }

    public function getBeneficiary(): Beneficiary
    {
        return $this->beneficiary;
    }
}
