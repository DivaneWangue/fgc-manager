<?php

namespace App\Finance\Controller;

use App\Activity\Entity\Activity;
use App\Finance\Dto\ExpenseInput;
use App\Finance\Dto\FinanceView;
use App\Finance\Dto\RejectInput;
use App\Finance\Entity\BudgetLine;
use App\Finance\Entity\Expense;
use App\Finance\Entity\ExpenseStatus;
use App\Finance\Repository\ExpenseRepository;
use App\Finance\Security\ExpenseVoter;
use App\Finance\Service\ExpenseService;
use App\Identity\Entity\Role;
use App\Project\Entity\Project;
use App\Project\Security\ProjectAccess;
use App\Shared\Attachment\Service\AttachmentService;
use App\Shared\Exception\BusinessRuleException;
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
 * Dépenses et circuit de validation (§ 4.3).
 */
#[Route('/api/v1/expenses', name: 'api_expenses_')]
final class ExpenseController extends ApiController
{
    public function __construct(
        private readonly ExpenseRepository $expenses,
        private readonly ExpenseService $expenseService,
        private readonly ProjectAccess $access,
    ) {
    }

    /**
     * Liste filtrable : ?status=submitted pour l'écran de validation du financier.
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        if (Role::Donor === $user->getRole()) {
            throw $this->createAccessDeniedException();
        }

        $qb = $this->expenses->searchQuery(
            $request->query->getInt('projectId') ?: null,
            ExpenseStatus::tryFrom($request->query->getString('status')),
            Period::fromRequest($request),
            $request->query->getString('search') ?: null,
        );
        // Un animateur ne voit que les dépenses qu'il a saisies
        if (Role::FieldAgent === $user->getRole()) {
            $qb->andWhere('e.createdBy = :me')->setParameter('me', $user);
        } else {
            $this->access->restrict($qb, 'p', $user);
        }

        return $this->json(Paginator::paginate($qb, $request, FinanceView::expense(...)));
    }

    /** Création en brouillon ; le justificatif est ajouté ensuite (POST /expenses/{id}/receipt). */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] ExpenseInput $input): JsonResponse
    {
        $project = $this->reference(Project::class, $input->projectId, 'projectId');
        $this->denyAccessUnlessGranted(ExpenseVoter::CREATE, $project);

        $expense = $this->expenseService->create(
            $project,
            $this->reference(BudgetLine::class, $input->budgetLineId, 'budgetLineId'),
            (string) $input->label,
            Money::normalize($input->amount),
            new \DateTimeImmutable((string) $input->date),
            $this->reference(Activity::class, $input->activityId, 'activityId'),
            $input->category,
            $this->currentUser(),
        );
        $this->entityManager->flush();

        return $this->created(FinanceView::expense($expense));
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    #[IsGranted(ExpenseVoter::VIEW, 'expense')]
    public function show(Expense $expense): JsonResponse
    {
        return $this->json(FinanceView::expense($expense));
    }

    /** Modifiable tant qu'elle est en brouillon ou rejetée. */
    #[Route('/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted(ExpenseVoter::EDIT, 'expense')]
    public function update(Expense $expense, #[MapRequestPayload] ExpenseInput $input): JsonResponse
    {
        if (null !== $input->projectId && $input->projectId !== $expense->getProject()->getId()) {
            throw new BusinessRuleException('expense.project_immutable');
        }
        if (null !== $input->budgetLineId) {
            $expense->setBudgetLine($this->reference(BudgetLine::class, $input->budgetLineId, 'budgetLineId'));
        }
        if (null !== $input->activityId) {
            $expense->setActivity($this->reference(Activity::class, $input->activityId, 'activityId'));
        }
        $this->expenseService->checkConsistency($expense->getProject(), $expense->getBudgetLine(), $expense->getActivity());

        if (null !== $input->label) {
            $expense->setLabel($input->label);
        }
        if (null !== $input->amount) {
            $expense->setAmount(Money::normalize($input->amount));
        }
        if (null !== $input->date) {
            $expense->setDate(new \DateTimeImmutable($input->date));
        }
        if (null !== $input->category) {
            $expense->setCategory($input->category ?: null);
        }
        $this->entityManager->flush();

        return $this->json(FinanceView::expense($expense));
    }

    /** Dépose le justificatif (multipart/form-data, champ « file »). */
    #[Route('/{id<\d+>}/receipt', name: 'receipt', methods: ['POST'])]
    #[IsGranted(ExpenseVoter::EDIT, 'expense')]
    public function uploadReceipt(Expense $expense, Request $request, AttachmentService $attachments): JsonResponse
    {
        $file = $request->files->get('file') ?? throw new BusinessRuleException('attachment.file_required');

        $previous = $expense->getReceipt();
        $receipt = $attachments->upload($file, 'expense', (int) $expense->getId(), $this->currentUser());
        $this->expenseService->attachReceipt($expense, $receipt);
        if ($previous) {
            $attachments->delete($previous);
        }
        $this->entityManager->flush();

        return $this->json(FinanceView::expense($expense));
    }

    #[Route('/{id<\d+>}/submit', name: 'submit', methods: ['POST'])]
    #[IsGranted(ExpenseVoter::SUBMIT, 'expense')]
    public function submit(Expense $expense): JsonResponse
    {
        if ('rejected' === $expense->getStatus()) {
            $this->expenseService->reopen($expense);
        }
        $this->expenseService->submit($expense);
        $this->entityManager->flush();

        return $this->json(FinanceView::expense($expense));
    }

    #[Route('/{id<\d+>}/validate', name: 'validate', methods: ['POST'])]
    #[IsGranted(ExpenseVoter::DECIDE, 'expense')]
    public function validate(Expense $expense): JsonResponse
    {
        $this->expenseService->validate($expense, $this->currentUser());
        $this->entityManager->flush();

        return $this->json(FinanceView::expense($expense));
    }

    #[Route('/{id<\d+>}/reject', name: 'reject', methods: ['POST'])]
    #[IsGranted(ExpenseVoter::DECIDE, 'expense')]
    public function reject(Expense $expense, #[MapRequestPayload] RejectInput $input): JsonResponse
    {
        $this->expenseService->reject($expense, $this->currentUser(), $input->reason);
        $this->entityManager->flush();

        return $this->json(FinanceView::expense($expense));
    }

    /** Seul un brouillon peut être supprimé. */
    #[Route('/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted(ExpenseVoter::EDIT, 'expense')]
    public function delete(Expense $expense, AttachmentService $attachments): JsonResponse
    {
        if (ExpenseStatus::Draft !== $expense->getState()) {
            throw BusinessRuleException::conflict('expense.only_draft_deletable');
        }
        if ($expense->getReceipt()) {
            $attachments->delete($expense->getReceipt());
        }
        $this->entityManager->remove($expense);
        $this->entityManager->flush();

        return $this->noContent();
    }
}
