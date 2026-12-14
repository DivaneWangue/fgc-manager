<?php

namespace App\Activity\Controller;

use App\Activity\Dto\ActivityInput;
use App\Activity\Dto\ActivityView;
use App\Activity\Entity\Activity;
use App\Activity\Entity\ActivityStatus;
use App\Activity\Repository\ActivityRepository;
use App\Activity\Security\ActivityVoter;
use App\Identity\Entity\User;
use App\Project\Entity\Project;
use App\Project\Security\ProjectAccess;
use App\Project\Security\ProjectVoter;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use App\Shared\Http\Money;
use App\Shared\Http\Paginator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1', name: 'api_activities_')]
final class ActivityController extends ApiController
{
    public function __construct(
        private readonly ActivityRepository $activities,
        private readonly ProjectAccess $access,
    ) {
    }

    /**
     * Activités visibles par l'utilisateur (« mes activités » pour un animateur : ?mine=1).
     */
    #[Route('/activities', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $qb = $this->activities->searchQuery(
            null,
            ActivityStatus::tryFrom($request->query->getString('status')),
            $request->query->getBoolean('mine') ? $user->getId() : ($request->query->getInt('responsibleId') ?: null),
        );
        if ($projectId = $request->query->getInt('projectId')) {
            $qb->andWhere('p.id = :projectId')->setParameter('projectId', $projectId);
        }
        $this->access->restrict($qb, 'p', $user);

        return $this->json(Paginator::paginate($qb, $request, ActivityView::from(...)));
    }

    #[Route('/projects/{id<\d+>}/activities', name: 'by_project', methods: ['GET'])]
    #[IsGranted(ProjectVoter::VIEW, 'project')]
    public function byProject(Project $project): JsonResponse
    {
        return $this->json(array_map(
            ActivityView::from(...),
            $this->activities->searchQuery($project, null, null)->getQuery()->getResult(),
        ));
    }

    #[Route('/projects/{id<\d+>}/activities', name: 'create', methods: ['POST'])]
    #[IsGranted(ProjectVoter::EDIT, 'project')]
    public function create(Project $project, #[MapRequestPayload(validationGroups: ['Default', 'create'])] ActivityInput $input): JsonResponse
    {
        $activity = new Activity($project, (string) $input->title);
        $this->apply($activity, $input);
        $this->entityManager->persist($activity);
        $this->entityManager->flush();

        return $this->created(ActivityView::from($activity));
    }

    #[Route('/activities/{id<\d+>}', name: 'show', methods: ['GET'])]
    #[IsGranted(ActivityVoter::VIEW, 'activity')]
    public function show(Activity $activity): JsonResponse
    {
        return $this->json(ActivityView::from($activity));
    }

    /**
     * L'animateur responsable peut mettre à jour l'avancement, le statut et les
     * dates réelles ; le reste est réservé au chef de projet.
     */
    #[Route('/activities/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted(ActivityVoter::FIELD_ENTRY, 'activity')]
    public function update(Activity $activity, #[MapRequestPayload] ActivityInput $input): JsonResponse
    {
        if (!$this->isGranted(ActivityVoter::EDIT, $activity)) {
            $restricted = [$input->title, $input->description, $input->plannedStartDate, $input->plannedEndDate, $input->responsibleId, $input->allocatedBudget];
            if ([] !== array_filter($restricted, static fn ($v) => null !== $v)) {
                throw new BusinessRuleException('activity.field_agent_limited', [], 403);
            }
        }

        if (null !== $input->title) {
            $activity->setTitle($input->title);
        }
        $this->apply($activity, $input);
        $this->entityManager->flush();

        return $this->json(ActivityView::from($activity));
    }

    #[Route('/activities/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted(ActivityVoter::EDIT, 'activity')]
    public function delete(Activity $activity): JsonResponse
    {
        $this->entityManager->remove($activity);
        $this->entityManager->flush();

        return $this->noContent();
    }

    private function apply(Activity $activity, ActivityInput $input): void
    {
        if (null !== $input->description) {
            $activity->setDescription($input->description ?: null);
        }
        if (null !== $input->plannedStartDate || null !== $input->plannedEndDate) {
            $start = $input->plannedStartDate ? new \DateTimeImmutable($input->plannedStartDate) : $activity->getPlannedStartDate();
            $end = $input->plannedEndDate ? new \DateTimeImmutable($input->plannedEndDate) : $activity->getPlannedEndDate();
            if ($start && $end && $end < $start) {
                throw new BusinessRuleException('activity.invalid_dates');
            }
            $activity->setPlannedDates($start, $end);
        }
        if (null !== $input->actualStartDate || null !== $input->actualEndDate) {
            $activity->setActualDates(
                $input->actualStartDate ? new \DateTimeImmutable($input->actualStartDate) : $activity->getActualStartDate(),
                $input->actualEndDate ? new \DateTimeImmutable($input->actualEndDate) : $activity->getActualEndDate(),
            );
        }
        if (null !== $input->status) {
            $activity->setStatus($input->status);
            if (ActivityStatus::Completed === $input->status) {
                $activity->setProgress(100);
            }
        }
        if (null !== $input->responsibleId) {
            $activity->setResponsible($this->reference(User::class, $input->responsibleId, 'responsibleId'));
        }
        if (null !== $input->allocatedBudget) {
            $activity->setAllocatedBudget(Money::normalize($input->allocatedBudget));
        }
        if (null !== $input->progress) {
            $activity->setProgress($input->progress);
        }
    }
}
