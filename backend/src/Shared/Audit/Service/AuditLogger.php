<?php

namespace App\Shared\Audit\Service;

use App\Identity\Entity\User;
use App\Shared\Audit\Entity\AuditLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Trace une action sensible. L'entrée est enregistrée au prochain flush,
 * dans la même transaction que l'action elle-même.
 */
final readonly class AuditLogger
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function log(
        string $action,
        ?object $entity = null,
        ?array $before = null,
        ?array $after = null,
        ?User $actor = null,
    ): void {
        $actor ??= $this->security->getUser();

        $this->entityManager->persist(new AuditLog(
            $actor instanceof User ? $actor : null,
            $action,
            $entity ? self::entityType($entity) : null,
            $entity && method_exists($entity, 'getId') ? $entity->getId() : null,
            $before,
            $after,
            $this->requestStack->getMainRequest()?->getClientIp(),
        ));
    }

    /** Nom court de l'entité, ex. « expense » pour App\Finance\Entity\Expense. */
    public static function entityType(object $entity): string
    {
        $short = (new \ReflectionClass($entity))->getShortName();

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $short));
    }
}
