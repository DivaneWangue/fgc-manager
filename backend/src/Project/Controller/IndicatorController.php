<?php

namespace App\Project\Controller;

use App\Project\Dto\IndicatorInput;
use App\Project\Entity\Indicator;
use App\Project\Entity\Project;
use App\Project\Repository\IndicatorRepository;
use App\Project\Security\ProjectVoter;
use App\Shared\Http\ApiController;
use App\Shared\Http\Money;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Indicateurs d'impact d'un projet (environnementaux, sociaux, financiers).
 */
#[Route('/api/v1', name: 'api_indicators_')]
final class IndicatorController extends ApiController
{
    #[Route('/projects/{id<\d+>}/indicators', name: 'list', methods: ['GET'])]
    #[IsGranted(ProjectVoter::VIEW, 'project')]
    public function list(Project $project, IndicatorRepository $indicators): JsonResponse
    {
        return $this->json(array_map(self::view(...), $indicators->findBy(['project' => $project], ['type' => 'ASC', 'name' => 'ASC'])));
    }

    #[Route('/projects/{id<\d+>}/indicators', name: 'create', methods: ['POST'])]
    #[IsGranted(ProjectVoter::EDIT, 'project')]
    public function create(Project $project, #[MapRequestPayload(validationGroups: ['Default', 'create'])] IndicatorInput $input): JsonResponse
    {
        $indicator = new Indicator($project, $input->type, (string) $input->name, (string) $input->unit);
        $this->apply($indicator, $input);
        $this->entityManager->persist($indicator);
        $this->entityManager->flush();

        return $this->created(self::view($indicator));
    }

    #[Route('/indicators/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    public function update(Indicator $indicator, #[MapRequestPayload] IndicatorInput $input): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::EDIT, $indicator->getProject());

        if (null !== $input->type) {
            $indicator->setType($input->type);
        }
        if (null !== $input->name) {
            $indicator->setName($input->name);
        }
        if (null !== $input->unit) {
            $indicator->setUnit($input->unit);
        }
        $this->apply($indicator, $input);
        $this->entityManager->flush();

        return $this->json(self::view($indicator));
    }

    #[Route('/indicators/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    public function delete(Indicator $indicator): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::EDIT, $indicator->getProject());
        $this->entityManager->remove($indicator);
        $this->entityManager->flush();

        return $this->noContent();
    }

    private function apply(Indicator $indicator, IndicatorInput $input): void
    {
        if (null !== $input->targetValue) {
            $indicator->setTargetValue(Money::normalize($input->targetValue));
        }
        if (null !== $input->achievedValue) {
            $indicator->setAchievedValue(Money::normalize($input->achievedValue));
        }
        if (null !== $input->period) {
            $indicator->setPeriod($input->period ?: null);
        }
    }

    /** @return array<string, mixed> */
    public static function view(Indicator $indicator): array
    {
        return [
            'id' => $indicator->getId(),
            'projectId' => $indicator->getProject()->getId(),
            'type' => $indicator->getType()->value,
            'name' => $indicator->getName(),
            'unit' => $indicator->getUnit(),
            'targetValue' => $indicator->getTargetValue(),
            'achievedValue' => $indicator->getAchievedValue(),
            'achievementRate' => Money::percent($indicator->getAchievedValue(), $indicator->getTargetValue()),
            'period' => $indicator->getPeriod(),
        ];
    }
}
