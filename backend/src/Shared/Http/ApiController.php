<?php

namespace App\Shared\Http;

use App\Identity\Entity\User;
use App\Shared\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Base des contrôleurs de l'API : utilisateur courant typé et réponses JSON.
 */
abstract class ApiController extends AbstractController
{
    protected EntityManagerInterface $entityManager;

    #[Required]
    public function setEntityManager(EntityManagerInterface $entityManager): void
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Charge une entité référencée dans le corps de la requête (ex. donorId).
     * Renvoie null si l'identifiant est null, une erreur 422 s'il est inconnu.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    protected function reference(string $class, ?int $id, string $field): ?object
    {
        if (null === $id) {
            return null;
        }

        return $this->entityManager->find($class, $id)
            ?? throw new BusinessRuleException('error.reference_not_found', ['%field%' => $field, '%id%' => $id]);
    }

    protected function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    protected function created(mixed $data): JsonResponse
    {
        return $this->json($data, 201);
    }

    protected function noContent(): JsonResponse
    {
        return new JsonResponse(null, 204);
    }
}
