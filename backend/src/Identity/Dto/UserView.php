<?php

namespace App\Identity\Dto;

use App\Identity\Entity\User;

final class UserView
{
    /**
     * @return array<string, mixed>
     */
    public static function from(User $user): array
    {
        return [
            'id' => $user->getId(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'fullName' => $user->getFullName(),
            'initials' => $user->getInitials(),
            'email' => $user->getEmail(),
            'phone' => $user->getPhone(),
            'role' => $user->getRole()->value,
            'region' => $user->getRegion(),
            'locale' => $user->getLocale(),
            'avatar' => $user->getAvatar(),
            'active' => $user->isActive(),
            'mustChangePassword' => $user->mustChangePassword(),
            'createdAt' => $user->getCreatedAt()->format(\DATE_ATOM),
            'lastLoginAt' => $user->getLastLoginAt()?->format(\DATE_ATOM),
        ];
    }

    /** Version courte, pour les relations (responsable, auteur…). */
    public static function summary(?User $user): ?array
    {
        return $user ? [
            'id' => $user->getId(),
            'fullName' => $user->getFullName(),
            'initials' => $user->getInitials(),
            'avatar' => $user->getAvatar(),
        ] : null;
    }
}
