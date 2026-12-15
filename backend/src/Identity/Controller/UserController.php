<?php

namespace App\Identity\Controller;

use App\Identity\Dto\CreateUserInput;
use App\Identity\Dto\UpdateUserInput;
use App\Identity\Dto\UserView;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use App\Identity\Service\UserManager;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use App\Shared\Http\Paginator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des utilisateurs : réservée à l'Administrateur (§ 2 et § 4.8).
 */
#[Route('/api/v1/users', name: 'api_users_')]
#[IsGranted('ROLE_ADMIN')]
final class UserController extends ApiController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserManager $userManager,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $role = Role::tryFrom((string) $request->query->get('role'));
        $active = $request->query->has('active') ? $request->query->getBoolean('active') : null;

        return $this->json(Paginator::paginate(
            $this->users->searchQuery($request->query->getString('search') ?: null, $role, $active),
            $request,
            UserView::from(...),
        ));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateUserInput $input): JsonResponse
    {
        $user = $this->userManager->create(
            $input->firstName,
            $input->lastName,
            $input->email,
            $input->role,
            $input->phone,
            $input->region,
            $input->locale,
            $input->avatar,
        );

        return $this->created(UserView::from($user));
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(User $user): JsonResponse
    {
        return $this->json(UserView::from($user));
    }

    #[Route('/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    public function update(User $user, #[MapRequestPayload] UpdateUserInput $input): JsonResponse
    {
        $actor = $this->currentUser();

        $user->rename($input->firstName ?? $user->getFirstName(), $input->lastName ?? $user->getLastName());
        if (null !== $input->email && $input->email !== $user->getEmail()) {
            $existing = $this->users->findOneByEmail($input->email);
            if ($existing && $existing !== $user) {
                throw BusinessRuleException::conflict('user.email_taken', ['%email%' => $input->email]);
            }
            $user->setEmail($input->email);
        }
        if (null !== $input->phone) {
            $user->setPhone($input->phone ?: null);
        }
        if (null !== $input->region) {
            $user->setRegion($input->region ?: null);
        }
        if (null !== $input->role) {
            $this->userManager->changeRole($user, $input->role, $actor);
        }
        if (null !== $input->avatar) {
            $user->setAvatar($input->avatar);
        }
        if (null !== $input->active) {
            $this->userManager->setActive($user, $input->active, $actor);
        }
        $this->entityManager->flush();

        return $this->json(UserView::from($user));
    }

    #[Route('/{id<\d+>}/reset-password', name: 'reset_password', methods: ['POST'])]
    public function resetPassword(User $user): JsonResponse
    {
        $this->userManager->resetPassword($user);

        return $this->noContent();
    }
}
