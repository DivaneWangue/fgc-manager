<?php

namespace App\Shared\Notification\Controller;

use App\Shared\Http\ApiController;
use App\Shared\Http\Paginator;
use App\Shared\Notification\Entity\Notification;
use App\Shared\Notification\Repository\NotificationRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Notifications de l'utilisateur connecté.
 */
#[Route('/api/v1/notifications', name: 'api_notifications_')]
final class NotificationController extends ApiController
{
    public function __construct(private readonly NotificationRepository $notifications)
    {
    }

    /** ?unread=1 pour les non lues ; « unreadCount » sert au badge de la cloche. */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $qb = $this->notifications->createQueryBuilder('n')
            ->where('n.user = :user')->setParameter('user', $user)
            ->orderBy('n.createdAt', 'DESC')->addOrderBy('n.id', 'DESC');
        if ($request->query->getBoolean('unread')) {
            $qb->andWhere('n.read = false');
        }

        $page = Paginator::paginate($qb, $request, self::view(...));
        $page['meta']['unreadCount'] = $this->notifications->count(['user' => $user, 'read' => false]);

        return $this->json($page);
    }

    #[Route('/{id<\d+>}/read', name: 'read', methods: ['POST'])]
    public function markRead(Notification $notification): JsonResponse
    {
        if ($notification->getUser() !== $this->currentUser()) {
            throw $this->createNotFoundException();
        }
        $notification->markRead();
        $this->entityManager->flush();

        return $this->json(self::view($notification));
    }

    #[Route('/read-all', name: 'read_all', methods: ['POST'])]
    public function markAllRead(): JsonResponse
    {
        $this->notifications->createQueryBuilder('n')
            ->update()
            ->set('n.read', 'true')
            ->where('n.user = :user AND n.read = false')
            ->setParameter('user', $this->currentUser())
            ->getQuery()->execute();

        return $this->noContent();
    }

    /** @return array<string, mixed> */
    private static function view(Notification $notification): array
    {
        return [
            'id' => $notification->getId(),
            'type' => $notification->getType(),
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'data' => $notification->getData(),
            'read' => $notification->isRead(),
            'channel' => $notification->getChannel()->value,
            'deliveryStatus' => $notification->getDeliveryStatus()->value,
            'createdAt' => $notification->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
