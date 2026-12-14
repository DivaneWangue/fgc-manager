<?php

namespace App\Finance\Controller;

use App\Finance\Dto\FinanceView;
use App\Finance\Dto\RevenueInput;
use App\Finance\Entity\Revenue;
use App\Finance\Entity\RevenueType;
use App\Finance\Repository\RevenueRepository;
use App\Identity\Entity\Role;
use App\Project\Entity\Project;
use App\Project\Security\ProjectAccess;
use App\Project\Security\ProjectVoter;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Http\ApiController;
use App\Shared\Http\Money;
use App\Shared\Http\Paginator;
use App\Shared\Http\Period;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Recettes : saisies par l'Administrateur ou le Financier, consultées
 * par le chef de projet pour ses projets.
 */
#[Route('/api/v1/revenues', name: 'api_revenues_')]
final class RevenueController extends ApiController
{
    public function __construct(
        private readonly RevenueRepository $revenues,
        private readonly ProjectAccess $access,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        if (!$user->hasRole(Role::Admin, Role::Accountant, Role::ProjectManager)) {
            throw $this->createAccessDeniedException();
        }

        $period = Period::fromRequest($request);
        $qb = $this->revenues->createQueryBuilder('r')
            ->join('r.project', 'p')->addSelect('p')
            ->orderBy('r.date', 'DESC')
            ->addOrderBy('r.id', 'DESC');
        if ($projectId = $request->query->getInt('projectId')) {
            $qb->andWhere('p.id = :project')->setParameter('project', $projectId);
        }
        if ($type = RevenueType::tryFrom($request->query->getString('type'))) {
            $qb->andWhere('r.type = :type')->setParameter('type', $type);
        }
        if ($period->from) {
            $qb->andWhere('r.date >= :from')->setParameter('from', $period->from);
        }
        if ($period->to) {
            $qb->andWhere('r.date <= :to')->setParameter('to', $period->to);
        }
        $this->access->restrict($qb, 'p', $user);

        return $this->json(Paginator::paginate($qb, $request, FinanceView::revenue(...)));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted(new \Symfony\Component\ExpressionLanguage\Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_ACCOUNTANT")'))]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] RevenueInput $input): JsonResponse
    {
        $project = $this->reference(Project::class, $input->projectId, 'projectId');
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        $revenue = new Revenue(
            $project,
            Money::normalize($input->amount),
            (string) $input->source,
            new \DateTimeImmutable((string) $input->date),
            $input->type,
            $this->currentUser(),
        );
        $this->entityManager->persist($revenue);
        $this->entityManager->flush();
        $this->auditLogger->log('revenue.created', $revenue, after: ['amount' => $revenue->getAmount()]);
        $this->entityManager->flush();

        return $this->created(FinanceView::revenue($revenue));
    }

    #[Route('/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted(new \Symfony\Component\ExpressionLanguage\Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_ACCOUNTANT")'))]
    public function update(Revenue $revenue, #[MapRequestPayload] RevenueInput $input): JsonResponse
    {
        $before = ['amount' => $revenue->getAmount(), 'date' => $revenue->getDate()->format('Y-m-d')];
        if (null !== $input->amount) {
            $revenue->setAmount(Money::normalize($input->amount));
        }
        if (null !== $input->source) {
            $revenue->setSource($input->source);
        }
        if (null !== $input->date) {
            $revenue->setDate(new \DateTimeImmutable($input->date));
        }
        if (null !== $input->type) {
            $revenue->setType($input->type);
        }
        $this->auditLogger->log('revenue.updated', $revenue, $before, ['amount' => $revenue->getAmount(), 'date' => $revenue->getDate()->format('Y-m-d')]);
        $this->entityManager->flush();

        return $this->json(FinanceView::revenue($revenue));
    }

    #[Route('/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted(new \Symfony\Component\ExpressionLanguage\Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_ACCOUNTANT")'))]
    public function delete(Revenue $revenue): JsonResponse
    {
        $this->auditLogger->log('revenue.deleted', $revenue, ['amount' => $revenue->getAmount(), 'source' => $revenue->getSource()]);
        $this->entityManager->remove($revenue);
        $this->entityManager->flush();

        return $this->noContent();
    }
}
