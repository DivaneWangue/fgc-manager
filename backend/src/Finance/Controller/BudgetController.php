<?php

namespace App\Finance\Controller;

use App\Finance\Dto\BudgetLineInput;
use App\Finance\Dto\FinanceView;
use App\Finance\Entity\BudgetLine;
use App\Finance\Service\BudgetService;
use App\Project\Entity\Project;
use App\Project\Security\ProjectVoter;
use App\Shared\Http\ApiController;
use App\Shared\Http\Money;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Budget d'un projet : lignes budgétaires et écarts prévu / réalisé (§ 4.3).
 */
#[Route('/api/v1', name: 'api_budget_')]
final class BudgetController extends ApiController
{
    public function __construct(
        private readonly BudgetService $budget,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /** Écarts par ligne, calculés en temps réel sur les dépenses validées. */
    #[Route('/projects/{id<\d+>}/budget', name: 'summary', methods: ['GET'])]
    #[IsGranted(ProjectVoter::FINANCE_VIEW, 'project')]
    public function summary(Project $project): JsonResponse
    {
        return $this->json($this->budget->summary($project));
    }

    #[Route('/projects/{id<\d+>}/budget-lines', name: 'create_line', methods: ['POST'])]
    #[IsGranted(ProjectVoter::BUDGET, 'project')]
    public function createLine(Project $project, #[MapRequestPayload(validationGroups: ['Default', 'create'])] BudgetLineInput $input): JsonResponse
    {
        $result = $this->budget->addLine($project, (string) $input->category, Money::normalize($input->plannedAmount));
        $this->entityManager->flush();

        return $this->created($this->view($result));
    }

    #[Route('/budget-lines/{id<\d+>}', name: 'update_line', methods: ['PATCH'])]
    public function updateLine(BudgetLine $line, #[MapRequestPayload] BudgetLineInput $input): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::BUDGET, $line->getProject());

        $result = $this->budget->updateLine(
            $line,
            $input->category,
            null !== $input->plannedAmount ? Money::normalize($input->plannedAmount) : null,
        );
        $this->entityManager->flush();

        return $this->json($this->view($result));
    }

    #[Route('/budget-lines/{id<\d+>}', name: 'delete_line', methods: ['DELETE'])]
    public function deleteLine(BudgetLine $line): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::BUDGET, $line->getProject());
        $this->budget->deleteLine($line);
        $this->entityManager->flush();

        return $this->noContent();
    }

    /**
     * @param array{line: BudgetLine, warning: array{code: string, parameters: array<string, string>}|null} $result
     *
     * @return array<string, mixed>
     */
    private function view(array $result): array
    {
        $view = FinanceView::budgetLine($result['line']);
        if ($result['warning']) {
            $view['warning'] = [
                'code' => $result['warning']['code'],
                'message' => $this->translator->trans($result['warning']['code'], $result['warning']['parameters']),
            ];
        }

        return $view;
    }
}
