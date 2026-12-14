<?php

namespace App\Project\Controller;

use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Dto\ProjectInput;
use App\Project\Dto\ProjectView;
use App\Project\Dto\StatusInput;
use App\Project\Entity\Donor;
use App\Project\Entity\Project;
use App\Project\Entity\ProjectStatus;
use App\Project\Entity\StrategicAxis;
use App\Project\Repository\ProjectRepository;
use App\Project\Security\ProjectAccess;
use App\Project\Security\ProjectVoter;
use App\Project\Service\ProjectMetrics;
use App\Project\Service\ProjectService;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use App\Shared\Http\Money;
use App\Shared\Http\Paginator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1/projects', name: 'api_projects_')]
final class ProjectController extends ApiController
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectService $projectService,
        private readonly ProjectAccess $access,
        private readonly ProjectMetrics $metrics,
    ) {
    }

    /**
     * Projets visibles par l'utilisateur, filtrables par recherche, statut,
     * région, bailleur et axe stratégique.
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $query = $request->query;
        $qb = $this->projects->searchQuery([
            'search' => $query->getString('search') ?: null,
            'status' => ProjectStatus::tryFrom($query->getString('status')),
            'region' => $query->getString('region') ?: null,
            'donorId' => $query->getInt('donorId') ?: null,
            'axisId' => $query->getInt('axisId') ?: null,
            'includeArchived' => $query->getBoolean('includeArchived'),
        ]);
        $this->access->restrict($qb, 'p', $this->currentUser());

        $page = Paginator::paginate($qb, $request, static fn (Project $project) => $project);
        $metrics = $this->metrics->forProjects($page['items']);
        $page['items'] = array_map(static fn (Project $p) => ProjectView::from($p, $metrics[$p->getId()]), $page['items']);

        return $this->json($page);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted(new \Symfony\Component\ExpressionLanguage\Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_PROJECT_MANAGER")'))]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] ProjectInput $input): JsonResponse
    {
        $user = $this->currentUser();

        $project = $this->projectService->create(
            (string) $input->title,
            new \DateTimeImmutable((string) $input->startDate),
            new \DateTimeImmutable((string) $input->endDate),
            fn (Project $project) => $this->apply($project, $input, $user),
            $user,
        );

        return $this->created(ProjectView::from($project, $this->metrics->forProject($project)));
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    #[IsGranted(ProjectVoter::VIEW, 'project')]
    public function show(Project $project): JsonResponse
    {
        return $this->json(ProjectView::from($project, $this->metrics->forProject($project)));
    }

    #[Route('/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted(ProjectVoter::EDIT, 'project')]
    public function update(Project $project, #[MapRequestPayload] ProjectInput $input): JsonResponse
    {
        if (null !== $input->title) {
            $project->setTitle($input->title);
        }
        if (null !== $input->startDate || null !== $input->endDate) {
            $this->projectService->changeDates(
                $project,
                $input->startDate ? new \DateTimeImmutable($input->startDate) : $project->getStartDate(),
                $input->endDate ? new \DateTimeImmutable($input->endDate) : $project->getEndDate(),
            );
        }
        $this->apply($project, $input, $this->currentUser());
        $this->entityManager->flush();

        return $this->json(ProjectView::from($project, $this->metrics->forProject($project)));
    }

    /** Planifié → En cours → Terminé / Suspendu : Administrateur uniquement. */
    #[Route('/{id<\d+>}/status', name: 'status', methods: ['POST'])]
    #[IsGranted(ProjectVoter::MANAGE, 'project')]
    public function changeStatus(Project $project, #[MapRequestPayload] StatusInput $input): JsonResponse
    {
        $this->projectService->changeStatus($project, $input->status);

        return $this->json(ProjectView::from($project, $this->metrics->forProject($project)));
    }

    #[Route('/{id<\d+>}/archive', name: 'archive', methods: ['POST'])]
    #[IsGranted(ProjectVoter::MANAGE, 'project')]
    public function archive(Project $project): JsonResponse
    {
        $this->projectService->setArchived($project, true);

        return $this->json(ProjectView::from($project));
    }

    #[Route('/{id<\d+>}/restore', name: 'restore', methods: ['POST'])]
    #[IsGranted(ProjectVoter::MANAGE, 'project')]
    public function restore(Project $project): JsonResponse
    {
        $this->projectService->setArchived($project, false);

        return $this->json(ProjectView::from($project));
    }

    /** Impossible si le projet a des dépenses validées : il faut l'archiver. */
    #[Route('/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted(ProjectVoter::MANAGE, 'project')]
    public function delete(Project $project): JsonResponse
    {
        $this->projectService->delete($project);

        return $this->noContent();
    }

    private function apply(Project $project, ProjectInput $input, User $user): void
    {
        if (null !== $input->description) {
            $project->setDescription($input->description ?: null);
        }
        if (null !== $input->objectives) {
            $project->setObjectives($input->objectives ?: null);
        }
        if (null !== $input->totalBudget) {
            $project->setTotalBudget(Money::normalize($input->totalBudget));
        }
        if (null !== $input->currency) {
            $project->setCurrency($input->currency);
        }
        if (null !== $input->region) {
            $project->setRegion($input->region ?: null);
        }
        if (null !== $input->strategicAxisId) {
            $project->setStrategicAxis($this->reference(StrategicAxis::class, $input->strategicAxisId, 'strategicAxisId'));
        }
        if (null !== $input->donorId) {
            $this->projectService->attachDonor($project, $this->reference(Donor::class, $input->donorId, 'donorId'));
        }
        if (null !== $input->managerId) {
            // Seul l'Administrateur choisit le responsable ; un chef de projet reste responsable de ses projets
            if (!$user->isAdmin() && $input->managerId !== $user->getId()) {
                throw new BusinessRuleException('project.manager_admin_only', [], 403);
            }
            $manager = $this->reference(User::class, $input->managerId, 'managerId');
            if (!$manager->hasRole(Role::Admin, Role::ProjectManager)) {
                throw new BusinessRuleException('project.invalid_manager');
            }
            $project->setManager($manager);
        }
    }
}
