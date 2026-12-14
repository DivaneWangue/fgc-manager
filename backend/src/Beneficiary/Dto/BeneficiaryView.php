<?php

namespace App\Beneficiary\Dto;

use App\Beneficiary\Entity\Beneficiary;

final class BeneficiaryView
{
    /** @return array<string, mixed> */
    public static function from(Beneficiary $beneficiary): array
    {
        return [
            'id' => $beneficiary->getId(),
            'lastName' => $beneficiary->getLastName(),
            'firstName' => $beneficiary->getFirstName(),
            'fullName' => $beneficiary->getFullName(),
            'gender' => $beneficiary->getGender()?->value,
            'birthDate' => $beneficiary->getBirthDate()?->format('Y-m-d'),
            'ageRange' => $beneficiary->getAgeRange()?->value,
            'region' => $beneficiary->getRegion(),
            'village' => $beneficiary->getVillage(),
            'phone' => $beneficiary->getPhone(),
            'category' => $beneficiary->getCategory()?->value,
            'createdAt' => $beneficiary->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
