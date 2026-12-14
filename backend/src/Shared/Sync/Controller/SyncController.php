<?php

namespace App\Shared\Sync\Controller;

use App\Identity\Dto\UserView;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use App\Shared\Http\Paginator;
use App\Shared\Sync\Dto\SyncInput;
use App\Shared\Sync\Entity\SyncConflict;
use App\Shared\Sync\Repository\SyncConflictRepository;
use App\Shared\Sync\Service\SyncService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Synchronisation de l'application mobile hors connexion (§ 4.7).
 */
#[Route('/api/v1/sync', name: 'api_sync_')]
final class SyncController extends ApiController
{
    public function __construct(private readonly SyncService $sync)
    {
    }

    /**
     * Traite chaque élément indépendamment : une erreur sur l'un n'empêche pas
     * l'enregistrement des autres. Résultat par élément, dans l'ordre d'envoi.
     */
    #[Route('', name: 'push', methods: ['POST'])]
    public function push(#[MapRequestPayload] SyncInput $input, TranslatorInterface $translator): JsonResponse
    {
        $user = $this->currentUser();
        $results = ['sessions' => [], 'productions' => [], 'serverTime' => (new \DateTimeImmutable())->format(\DATE_ATOM)];

        foreach (['sessions' => $input->sessions, 'productions' => $input->productions] as $kind => $items) {
            foreach ($items as $item) {
                try {
                    $result = 'sessions' === $kind ? $this->sync->syncSession($item, $user) : $this->sync->syncProduction($item, $user);
                } catch (BusinessRuleException $exception) {
                    $result = ['status' => 'error', 'error' => $exception->translationKey];
                }
                if (isset($result['error'])) {
                    $result['message'] = $translator->trans($result['error']);
                }
                $results[$kind][] = ['clientId' => $item->clientId] + $result;
            }
        }

        return $this->json($results);
    }

    #[Route('/conflicts', name: 'conflicts', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function conflicts(Request $request, SyncConflictRepository $conflicts): JsonResponse
    {
        $qb = $conflicts->createQueryBuilder('c')->orderBy('c.createdAt', 'DESC');
        if (!$request->query->getBoolean('all')) {
            $qb->where('c.status = :open')->setParameter('open', SyncConflict::OPEN);
        }

        return $this->json(Paginator::paginate($qb, $request, static fn (SyncConflict $c) => [
            'id' => $c->getId(),
            'entityType' => $c->getEntityType(),
            'entityId' => $c->getEntityId(),
            'status' => $c->getStatus(),
            'serverVersion' => $c->getServerData(),
            'clientVersion' => $c->getClientData(),
            'submittedBy' => UserView::summary($c->getSubmittedBy()),
            'resolvedBy' => UserView::summary($c->getResolvedBy()),
            'createdAt' => $c->getCreatedAt()->format(\DATE_ATOM),
            'resolvedAt' => $c->getResolvedAt()?->format(\DATE_ATOM),
        ]));
    }

    /** Corps : { "keep": "server" } ou { "keep": "client" }. */
    #[Route('/conflicts/{id<\d+>}/resolve', name: 'resolve', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function resolve(SyncConflict $conflict, Request $request): JsonResponse
    {
        $keep = $request->getPayload()->getString('keep');
        if (!\in_array($keep, ['server', 'client'], true)) {
            throw new BusinessRuleException('sync.invalid_choice');
        }
        $this->sync->resolve($conflict, 'client' === $keep, $this->currentUser());

        return $this->json(['id' => $conflict->getId(), 'status' => $conflict->getStatus()]);
    }
}
