<?php

namespace App\Project\Controller;

use App\Project\Dto\LabelInput;
use App\Project\Entity\StrategicAxis;
use App\Project\Repository\StrategicAxisRepository;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Axes stratégiques : lecture pour tous, modification par l'Administrateur.
 */
#[Route('/api/v1/strategic-axes', name: 'api_axes_')]
final class StrategicAxisController extends ApiController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(StrategicAxisRepository $axes): JsonResponse
    {
        return $this->json(array_map(self::view(...), $axes->findBy([], ['id' => 'ASC'])));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(#[MapRequestPayload] LabelInput $input, StrategicAxisRepository $axes): JsonResponse
    {
        if ($axes->findOneBy(['label' => $input->label])) {
            throw BusinessRuleException::conflict('axis.duplicate');
        }
        $axis = new StrategicAxis($input->label);
        $this->entityManager->persist($axis);
        $this->entityManager->flush();

        return $this->created(self::view($axis));
    }

    #[Route('/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(StrategicAxis $axis, #[MapRequestPayload] LabelInput $input): JsonResponse
    {
        $axis->setLabel($input->label);
        $this->entityManager->flush();

        return $this->json(self::view($axis));
    }

    #[Route('/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(StrategicAxis $axis): JsonResponse
    {
        $this->entityManager->remove($axis);
        $this->entityManager->flush();

        return $this->noContent();
    }

    /** @return array{id: ?int, label: string} */
    private static function view(StrategicAxis $axis): array
    {
        return ['id' => $axis->getId(), 'label' => $axis->getLabel()];
    }
}
