<?php

namespace App\Activity\Controller;

use App\Activity\Dto\ActivityView;
use App\Activity\Dto\AttendanceInput;
use App\Activity\Dto\SessionInput;
use App\Activity\Entity\Activity;
use App\Activity\Entity\Attendance;
use App\Activity\Entity\Session;
use App\Activity\Repository\SessionRepository;
use App\Activity\Security\ActivityVoter;
use App\Activity\Service\SessionService;
use App\Beneficiary\Dto\BeneficiaryView;
use App\Beneficiary\Entity\Beneficiary;
use App\Beneficiary\Security\BeneficiaryVoter;
use App\Project\Security\ProjectAccess;
use App\Shared\Http\ApiController;
use App\Shared\Http\Paginator;
use App\Shared\Http\Period;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Sessions de sensibilisation et campagnes (§ 4.2).
 */
#[Route('/api/v1', name: 'api_sessions_')]
final class SessionController extends ApiController
{
    public function __construct(
        private readonly SessionRepository $sessions,
        private readonly SessionService $sessionService,
        private readonly ProjectAccess $access,
    ) {
    }

    #[Route('/sessions', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $qb = $this->sessions->searchQuery(
            $request->query->getInt('activityId') ?: null,
            $request->query->getInt('projectId') ?: null,
            $request->query->getString('region') ?: null,
            Period::fromRequest($request),
        );
        $this->access->restrict($qb, 'p', $this->currentUser());

        $page = Paginator::paginate($qb, $request, static fn (Session $s) => $s);
        $counts = $this->attendeeCounts($page['items']);
        $page['items'] = array_map(static fn (Session $s) => ActivityView::session($s, $counts[$s->getId()] ?? 0), $page['items']);

        return $this->json($page);
    }

    #[Route('/activities/{id<\d+>}/sessions', name: 'create', methods: ['POST'])]
    #[IsGranted(ActivityVoter::FIELD_ENTRY, 'activity')]
    public function create(Activity $activity, #[MapRequestPayload(validationGroups: ['Default', 'create'])] SessionInput $input): JsonResponse
    {
        $session = $this->sessionService->create($activity, $input, $this->currentUser());
        $this->entityManager->flush();

        return $this->created(ActivityView::session($session, $this->attendeeCounts([$session])[$session->getId()] ?? 0));
    }

    #[Route('/sessions/{id<\d+>}', name: 'show', methods: ['GET'])]
    #[IsGranted(ActivityVoter::VIEW, 'session')]
    public function show(Session $session): JsonResponse
    {
        return $this->json(ActivityView::session($session, $this->attendeeCounts([$session])[$session->getId()] ?? 0));
    }

    #[Route('/sessions/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted(ActivityVoter::FIELD_ENTRY, 'session')]
    public function update(Session $session, #[MapRequestPayload] SessionInput $input): JsonResponse
    {
        $this->sessionService->apply($session, $input);
        $this->entityManager->flush();

        return $this->json(ActivityView::session($session, $this->attendeeCounts([$session])[$session->getId()] ?? 0));
    }

    #[Route('/sessions/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted(ActivityVoter::FIELD_ENTRY, 'session')]
    public function delete(Session $session): JsonResponse
    {
        $this->entityManager->remove($session);
        $this->entityManager->flush();

        return $this->noContent();
    }

    /** Liste des présents (données personnelles : rôles terrain et gestion uniquement). */
    #[Route('/sessions/{id<\d+>}/attendees', name: 'attendees', methods: ['GET'])]
    #[IsGranted(ActivityVoter::VIEW, 'session')]
    #[IsGranted(BeneficiaryVoter::ACCESS)]
    public function attendees(Session $session): JsonResponse
    {
        $attendances = $this->entityManager->getRepository(Attendance::class)->findBy(['session' => $session]);

        return $this->json(array_map(static fn (Attendance $a) => BeneficiaryView::from($a->getBeneficiary()), $attendances));
    }

    #[Route('/sessions/{id<\d+>}/attendees', name: 'add_attendees', methods: ['POST'])]
    #[IsGranted(ActivityVoter::FIELD_ENTRY, 'session')]
    public function addAttendees(Session $session, #[MapRequestPayload] AttendanceInput $input): JsonResponse
    {
        $result = $this->sessionService->addAttendees($session, $input->beneficiaryIds, $input->beneficiaries, $this->currentUser());
        $this->entityManager->flush();

        return $this->json($result + ['attendeesCount' => $this->attendeeCounts([$session])[$session->getId()] ?? 0]);
    }

    #[Route('/sessions/{id<\d+>}/attendees/{beneficiaryId<\d+>}', name: 'remove_attendee', methods: ['DELETE'])]
    #[IsGranted(ActivityVoter::FIELD_ENTRY, 'session')]
    public function removeAttendee(Session $session, int $beneficiaryId): JsonResponse
    {
        $beneficiary = $this->entityManager->find(Beneficiary::class, $beneficiaryId) ?? throw $this->createNotFoundException();
        $this->sessionService->removeAttendee($session, $beneficiary);
        $this->entityManager->flush();

        return $this->noContent();
    }

    /**
     * @param list<Session> $sessions
     *
     * @return array<int, int>
     */
    private function attendeeCounts(array $sessions): array
    {
        $ids = array_map(static fn (Session $s) => $s->getId(), $sessions);
        if (!$ids) {
            return [];
        }

        $rows = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(a.session) AS id, COUNT(a.id) AS total')
            ->from(Attendance::class, 'a')
            ->where('a.session IN (:ids)')
            ->groupBy('a.session')
            ->setParameter('ids', $ids)
            ->getQuery()->getArrayResult();

        return array_column(array_map(static fn ($r) => [(int) $r['id'], (int) $r['total']], $rows), 1, 0);
    }
}
