<?php

namespace App\Beneficiary\Entity;

use App\Beneficiary\Repository\BeneficiaryRepository;
use App\Identity\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Personne touchée par une session. Identifiée par nom + téléphone,
 * ou nom + village, pour éviter les doublons (§ 4.2).
 *
 * Données personnelles : seuls les rôles terrain et gestion y ont accès (§ 5).
 */
#[ORM\Entity(repositoryClass: BeneficiaryRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['name_key', 'phone_key'])]
#[ORM\Index(columns: ['name_key', 'village_key'])]
class Beneficiary
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 1, nullable: true, enumType: Gender::class)]
    private ?Gender $gender = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $birthDate = null;

    #[ORM\Column(length: 10, nullable: true, enumType: AgeRange::class)]
    private ?AgeRange $ageRange = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $region = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $village = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 20, nullable: true, enumType: BeneficiaryCategory::class)]
    private ?BeneficiaryCategory $category = null;

    /** Clés normalisées pour le dédoublonnage (minuscules, sans accents ni espaces). */
    #[ORM\Column(length: 255)]
    private string $nameKey = '';

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phoneKey = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $villageKey = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 100)]
        private string $lastName,
        #[ORM\Column(length: 100, nullable: true)]
        private ?string $firstName = null,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->refreshKeys();
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function refreshKeys(): void
    {
        $this->nameKey = self::normalizeName($this->lastName.' '.$this->firstName);
        $this->phoneKey = self::normalizePhone($this->phone);
        $this->villageKey = $this->village ? self::normalizeName($this->village) : null;
    }

    /** « N'Goa  Éloundou » → « ngoaeloundou » ; l'ordre nom / prénom n'importe pas. */
    public static function normalizeName(string $value): string
    {
        $ascii = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $value);
        $words = preg_split('/[^a-z0-9]+/', $ascii, -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        sort($words);

        return implode('', $words);
    }

    /** Garde les 9 derniers chiffres : « +237 6 99 12 34 56 » et « 699123456 » sont égaux. */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return $digits ? substr($digits, -9) : null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function rename(string $lastName, ?string $firstName): void
    {
        $this->lastName = $lastName;
        $this->firstName = $firstName;
        $this->refreshKeys();
    }

    public function getFullName(): string
    {
        return trim($this->lastName.' '.$this->firstName);
    }

    public function getGender(): ?Gender
    {
        return $this->gender;
    }

    public function setGender(?Gender $gender): void
    {
        $this->gender = $gender;
    }

    public function getBirthDate(): ?\DateTimeImmutable
    {
        return $this->birthDate;
    }

    public function setBirthDate(?\DateTimeImmutable $birthDate): void
    {
        $this->birthDate = $birthDate;
        if ($birthDate) {
            $this->ageRange = AgeRange::fromBirthDate($birthDate);
        }
    }

    public function getAgeRange(): ?AgeRange
    {
        return $this->ageRange;
    }

    public function setAgeRange(?AgeRange $ageRange): void
    {
        $this->ageRange = $ageRange;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): void
    {
        $this->region = $region;
    }

    public function getVillage(): ?string
    {
        return $this->village;
    }

    public function setVillage(?string $village): void
    {
        $this->village = $village;
        $this->refreshKeys();
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
        $this->refreshKeys();
    }

    public function getCategory(): ?BeneficiaryCategory
    {
        return $this->category;
    }

    public function setCategory(?BeneficiaryCategory $category): void
    {
        $this->category = $category;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): void
    {
        $this->createdBy = $createdBy;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
