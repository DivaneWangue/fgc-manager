<?php

namespace App\Beneficiary\Service;

use App\Beneficiary\Dto\BeneficiaryInput;
use App\Beneficiary\Entity\Beneficiary;
use App\Beneficiary\Repository\BeneficiaryRepository;
use App\Identity\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Enregistrement des bénéficiaires sans doublon (§ 4.2) : une personne déjà
 * connue (même nom et même téléphone, ou même nom et même village) est
 * réutilisée, et ses informations manquantes sont complétées.
 */
final class BeneficiaryRegistry
{
    /** @var array<string, Beneficiary> doublons créés dans la même requête, pas encore en base */
    private array $created = [];

    public function __construct(
        private readonly BeneficiaryRepository $beneficiaries,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array{beneficiary: Beneficiary, duplicate: bool}
     */
    public function findOrCreate(BeneficiaryInput $input, ?User $createdBy): array
    {
        $nameKey = Beneficiary::normalizeName($input->lastName.' '.$input->firstName);
        $phoneKey = Beneficiary::normalizePhone($input->phone);
        $villageKey = $input->village ? Beneficiary::normalizeName($input->village) : null;

        $existing = $this->beneficiaries->findDuplicate($nameKey, $phoneKey, $villageKey)
            ?? ($phoneKey ? ($this->created["$nameKey|p|$phoneKey"] ?? null) : null)
            ?? ($villageKey ? ($this->created["$nameKey|v|$villageKey"] ?? null) : null);

        if ($existing) {
            $this->complete($existing, $input);

            return ['beneficiary' => $existing, 'duplicate' => true];
        }

        $beneficiary = new Beneficiary((string) $input->lastName, $input->firstName ?: null);
        $beneficiary->setCreatedBy($createdBy);
        $this->apply($beneficiary, $input);
        $this->entityManager->persist($beneficiary);

        if ($phoneKey) {
            $this->created["$nameKey|p|$phoneKey"] = $beneficiary;
        }
        if ($villageKey) {
            $this->created["$nameKey|v|$villageKey"] = $beneficiary;
        }

        return ['beneficiary' => $beneficiary, 'duplicate' => false];
    }

    /** Applique toutes les valeurs envoyées (modification explicite). */
    public function apply(Beneficiary $beneficiary, BeneficiaryInput $input): void
    {
        if (null !== $input->lastName) {
            $beneficiary->rename($input->lastName, null !== $input->firstName ? ($input->firstName ?: null) : $beneficiary->getFirstName());
        }
        if (null !== $input->gender) {
            $beneficiary->setGender($input->gender);
        }
        if (null !== $input->birthDate) {
            $beneficiary->setBirthDate($input->birthDate ? new \DateTimeImmutable($input->birthDate) : null);
        }
        if (null !== $input->ageRange) {
            $beneficiary->setAgeRange($input->ageRange);
        }
        if (null !== $input->region) {
            $beneficiary->setRegion($input->region ?: null);
        }
        if (null !== $input->village) {
            $beneficiary->setVillage($input->village ?: null);
        }
        if (null !== $input->phone) {
            $beneficiary->setPhone($input->phone ?: null);
        }
        if (null !== $input->category) {
            $beneficiary->setCategory($input->category);
        }
    }

    /** Complète une fiche existante sans écraser ce qui est déjà renseigné. */
    private function complete(Beneficiary $beneficiary, BeneficiaryInput $input): void
    {
        if (!$beneficiary->getGender() && $input->gender) {
            $beneficiary->setGender($input->gender);
        }
        if (!$beneficiary->getBirthDate() && $input->birthDate) {
            $beneficiary->setBirthDate(new \DateTimeImmutable($input->birthDate));
        }
        if (!$beneficiary->getAgeRange() && $input->ageRange) {
            $beneficiary->setAgeRange($input->ageRange);
        }
        if (!$beneficiary->getRegion() && $input->region) {
            $beneficiary->setRegion($input->region);
        }
        if (!$beneficiary->getVillage() && $input->village) {
            $beneficiary->setVillage($input->village);
        }
        if (!$beneficiary->getPhone() && $input->phone) {
            $beneficiary->setPhone($input->phone);
        }
        if (!$beneficiary->getCategory() && $input->category) {
            $beneficiary->setCategory($input->category);
        }
    }
}
