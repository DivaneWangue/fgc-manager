<?php

namespace App\Project\Controller;

use App\Identity\Entity\Role;
use App\Identity\Service\UserManager;
use App\Project\Dto\DonorInput;
use App\Project\Entity\Donor;
use App\Project\Entity\Project;
use App\Project\Repository\DonorRepository;
use App\Project\Service\DonorAccountProvisioner;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Bailleurs. Lecture : Administrateur, Chef de projet, Financier.
 * Écriture : Administrateur. Le compte du bailleur est créé lors de son
 * rattachement à un projet, ou à la demande (POST /donors/{id}/access).
 */
#[Route('/api/v1/donors', name: 'api_donors_')]
final class DonorController extends ApiController
{
    public function __construct(private readonly DonorRepository $donors)
    {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->denyUnlessStaff();

        $donors = $this->donors->findBy([], ['name' => 'ASC']);
        $projectCounts = $this->projectCounts();

        return $this->json(array_map(fn (Donor $donor) => $this->view($donor, $projectCounts[$donor->getId()] ?? 0), $donors));
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(Donor $donor): JsonResponse
    {
        $this->denyUnlessStaff();

        return $this->json($this->view($donor, $this->projectCounts()[$donor->getId()] ?? 0));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] DonorInput $input): JsonResponse
    {
        $donor = new Donor((string) $input->name, $input->type);
        $this->apply($donor, $input);
        $this->entityManager->persist($donor);
        $this->entityManager->flush();

        return $this->created($this->view($donor, 0));
    }

    #[Route('/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(Donor $donor, #[MapRequestPayload] DonorInput $input): JsonResponse
    {
        if (null !== $input->name) {
            $donor->setName($input->name);
        }
        if (null !== $input->type) {
            $donor->setType($input->type);
        }
        $this->apply($donor, $input);
        $this->entityManager->flush();

        return $this->json($this->view($donor, $this->projectCounts()[$donor->getId()] ?? 0));
    }

    #[Route('/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Donor $donor): JsonResponse
    {
        $this->entityManager->remove($donor);
        $this->entityManager->flush();

        return $this->noContent();
    }

    /**
     * Ouvre (ou rouvre) l'accès du bailleur à son espace : crée son compte
     * avec un mot de passe temporaire envoyé par email s'il n'en a pas encore.
     */
    #[Route('/{id<\d+>}/access', name: 'grant_access', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function grantAccess(Donor $donor, DonorAccountProvisioner $provisioner, UserManager $userManager): JsonResponse
    {
        if (null === $donor->getEmail()) {
            throw new BusinessRuleException('donor.email_required');
        }

        $user = $donor->getUser();
        if (null === $user) {
            $provisioner->ensureAccount($donor);
            if (null === $donor->getUser()) {
                throw BusinessRuleException::conflict('user.email_taken', ['%email%' => $donor->getEmail()]);
            }
        } else {
            $userManager->setActive($user, true, $this->currentUser());
        }
        $this->entityManager->flush();

        return $this->json($this->view($donor, $this->projectCounts()[$donor->getId()] ?? 0));
    }

    /** Suspend l'accès du bailleur : son compte est désactivé et ses sessions fermées. */
    #[Route('/{id<\d+>}/access', name: 'revoke_access', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function revokeAccess(Donor $donor, UserManager $userManager): JsonResponse
    {
        if (null !== $donor->getUser()) {
            $userManager->setActive($donor->getUser(), false, $this->currentUser());
        }

        return $this->json($this->view($donor, $this->projectCounts()[$donor->getId()] ?? 0));
    }

    private function apply(Donor $donor, DonorInput $input): void
    {
        foreach (['country', 'contactName', 'email', 'phone'] as $field) {
            if (null !== $input->$field) {
                $donor->{'set'.ucfirst($field)}($input->$field ?: null);
            }
        }
    }

    private function denyUnlessStaff(): void
    {
        if (!$this->currentUser()->hasRole(Role::Admin, Role::ProjectManager, Role::Accountant)) {
            throw $this->createAccessDeniedException();
        }
    }

    /** @return array<int, int> */
    private function projectCounts(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(p.donor) AS id, COUNT(p.id) AS total')
            ->from(Project::class, 'p')
            ->where('p.donor IS NOT NULL')
            ->groupBy('p.donor')
            ->getQuery()->getArrayResult();

        return array_column(array_map(static fn ($r) => [(int) $r['id'], (int) $r['total']], $rows), 1, 0);
    }

    /** @return array<string, mixed> */
    private function view(Donor $donor, int $projects): array
    {
        $user = $donor->getUser();

        return [
            'id' => $donor->getId(),
            'name' => $donor->getName(),
            'type' => $donor->getType()->value,
            'country' => $donor->getCountry(),
            'contactName' => $donor->getContactName(),
            'email' => $donor->getEmail(),
            'phone' => $donor->getPhone(),
            'projectsCount' => $projects,
            // État de l'accès à l'espace bailleur
            'access' => null === $user ? 'none' : ($user->isActive() ? ($user->getLastLoginAt() ? 'active' : 'invited') : 'disabled'),
            'lastLoginAt' => $user?->getLastLoginAt()?->format(\DATE_ATOM),
            'createdAt' => $donor->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
