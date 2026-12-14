<?php

namespace App\Shared\Sync\Service;

use App\Activity\Dto\ActivityView;
use App\Activity\Dto\SessionInput;
use App\Activity\Entity\Activity;
use App\Activity\Entity\Session;
use App\Activity\Repository\SessionRepository;
use App\Activity\Security\ActivityVoter;
use App\Activity\Service\SessionService;
use App\Agr\Entity\AgrProduct;
use App\Agr\Entity\Production;
use App\Agr\Security\AgrVoter;
use App\Agr\Service\StockService;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\Money;
use App\Shared\Notification\Service\Notifier;
use App\Shared\Sync\Dto\SyncProductionInput;
use App\Shared\Sync\Dto\SyncSessionInput;
use App\Shared\Sync\Entity\SyncConflict;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Synchronisation des saisies hors connexion (§ 4.7).
 *
 * Chaque élément porte un identifiant client (UUID) : un renvoi ne crée pas de
 * doublon. Si une session a été modifiée en ligne depuis la version connue du
 * téléphone, les deux versions sont conservées dans un SyncConflict et
 * l'Administrateur est prévenu pour arbitrer.
 */
final readonly class SyncService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SessionRepository $sessions,
        private SessionService $sessionService,
        private StockService $stockService,
        private Security $security,
        private Notifier $notifier,
        private UserRepository $users,
    ) {
    }

    /**
     * @return array{status: string, id?: ?int, conflictId?: ?int, error?: string, updatedAt?: string}
     */
    public function syncSession(SyncSessionInput $input, User $user): array
    {
        $existing = $this->sessions->findOneByClientId($input->clientId);

        if (null === $existing) {
            $activity = $this->entityManager->find(Activity::class, $input->activityId);
            if (null === $activity || !$this->security->isGranted(ActivityVoter::FIELD_ENTRY, $activity)) {
                return ['status' => 'error', 'error' => 'sync.activity_forbidden'];
            }
            $session = $this->sessionService->create($activity, self::toSessionInput($input), $user, $input->clientId);
            $this->entityManager->flush();

            return ['status' => 'created', 'id' => $session->getId(), 'updatedAt' => $session->getUpdatedAt()->format(\DATE_ATOM)];
        }

        if (!$this->security->isGranted(ActivityVoter::FIELD_ENTRY, $existing)) {
            return ['status' => 'error', 'error' => 'sync.activity_forbidden'];
        }

        $base = $input->baseUpdatedAt ? new \DateTimeImmutable($input->baseUpdatedAt) : null;
        if (null === $base || $existing->getUpdatedAt() > $base) {
            // Modifiée en ligne depuis la dernière synchronisation : conflit
            $conflict = new SyncConflict('session', (int) $existing->getId(), ActivityView::session($existing), self::serialize($input), $user);
            $this->entityManager->persist($conflict);
            $this->notifier->notify(
                $this->users->findActiveByRoles(Role::Admin),
                'sync_conflict',
                ['%location%' => $existing->getLocation(), '%date%' => $existing->getDate()->format('d/m/Y')],
                ['sessionId' => $existing->getId()],
            );
            $this->entityManager->flush();

            return ['status' => 'conflict', 'id' => $existing->getId(), 'conflictId' => $conflict->getId()];
        }

        $this->applyClientVersion($existing, $input, $user);
        $this->entityManager->flush();

        return ['status' => 'updated', 'id' => $existing->getId(), 'updatedAt' => $existing->getUpdatedAt()->format(\DATE_ATOM)];
    }

    /**
     * @return array{status: string, id?: ?int, error?: string}
     */
    public function syncProduction(SyncProductionInput $input, User $user): array
    {
        $existing = $this->entityManager->getRepository(Production::class)->findOneBy(['clientId' => $input->clientId]);
        if ($existing) {
            return ['status' => 'duplicate', 'id' => $existing->getId()];
        }
        if (!$this->security->isGranted(AgrVoter::RECORD_PRODUCTION)) {
            return ['status' => 'error', 'error' => 'error.forbidden'];
        }

        $product = $this->entityManager->find(AgrProduct::class, $input->productId);
        if (null === $product || !$product->isActive()) {
            return ['status' => 'error', 'error' => 'agr.inactive_product'];
        }

        $production = $this->stockService->recordProduction(
            $product,
            new \DateTimeImmutable($input->date),
            Money::normalize($input->quantity),
            $input->zone,
            Money::normalize($input->productionCost ?? 0),
            $user,
            $input->clientId,
        );

        return ['status' => 'created', 'id' => $production->getId()];
    }

    /** Arbitrage de l'Administrateur : garder la version serveur ou celle du téléphone. */
    public function resolve(SyncConflict $conflict, bool $keepClient, User $admin): void
    {
        if (!$conflict->isOpen()) {
            throw BusinessRuleException::conflict('sync.conflict_closed');
        }

        if ($keepClient && 'session' === $conflict->getEntityType()) {
            $session = $this->entityManager->find(Session::class, $conflict->getEntityId())
                ?? throw new BusinessRuleException('sync.entity_deleted');
            $data = $conflict->getClientData();
            $data['beneficiaries'] = [];
            $this->sessionService->apply($session, new SessionInput(
                $data['date'] ?? null,
                $data['location'] ?? null,
                $data['theme'] ?? null,
                $data['participantsCount'] ?? null,
                $data['region'] ?? null,
                $data['medium'] ?? null,
                $data['latitude'] ?? null,
                $data['longitude'] ?? null,
            ));
        }

        $conflict->resolve($keepClient ? SyncConflict::KEPT_CLIENT : SyncConflict::KEPT_SERVER, $admin);
        $this->entityManager->flush();
    }

    private function applyClientVersion(Session $session, SyncSessionInput $input, User $user): void
    {
        $this->sessionService->apply($session, self::toSessionInput($input));
        if ($input->beneficiaries) {
            $this->sessionService->addAttendees($session, [], $input->beneficiaries, $user);
        }
    }

    private static function toSessionInput(SyncSessionInput $input): SessionInput
    {
        return new SessionInput(
            $input->date,
            $input->location,
            $input->theme,
            $input->participantsCount,
            $input->region,
            $input->medium,
            $input->latitude,
            $input->longitude,
            [],
            $input->beneficiaries,
        );
    }

    /** @return array<string, mixed> */
    private static function serialize(SyncSessionInput $input): array
    {
        return [
            'clientId' => $input->clientId,
            'activityId' => $input->activityId,
            'date' => $input->date,
            'location' => $input->location,
            'theme' => $input->theme,
            'participantsCount' => $input->participantsCount,
            'region' => $input->region,
            'medium' => $input->medium,
            'latitude' => $input->latitude,
            'longitude' => $input->longitude,
            'baseUpdatedAt' => $input->baseUpdatedAt,
            'beneficiariesCount' => \count($input->beneficiaries),
        ];
    }
}
