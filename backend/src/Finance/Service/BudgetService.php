<?php

namespace App\Finance\Service;

use App\Finance\Entity\BudgetLine;
use App\Finance\Repository\BudgetLineRepository;
use App\Finance\Repository\ExpenseRepository;
use App\Project\Entity\Project;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\Money;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Lignes budgétaires et calcul des écarts (§ 4.1 et § 4.3).
 */
final readonly class BudgetService
{
    public function __construct(
        private BudgetLineRepository $lines,
        private ExpenseRepository $expenses,
        private EntityManagerInterface $entityManager,
        private bool $budgetLinesStrict,
    ) {
    }

    /**
     * @return array{line: BudgetLine, warning: array{code: string, parameters: array<string, string>}|null}
     */
    public function addLine(Project $project, string $category, string $plannedAmount): array
    {
        if ($this->lines->findOneBy(['project' => $project, 'category' => $category])) {
            throw BusinessRuleException::conflict('budget.duplicate_category', ['%category%' => $category]);
        }

        $line = new BudgetLine($project, $category, $plannedAmount);
        $warning = $this->checkTotal($project, $line, $plannedAmount);
        $this->entityManager->persist($line);

        return ['line' => $line, 'warning' => $warning];
    }

    /**
     * @return array{line: BudgetLine, warning: array{code: string, parameters: array<string, string>}|null}
     */
    public function updateLine(BudgetLine $line, ?string $category, ?string $plannedAmount): array
    {
        $warning = null;
        if (null !== $category && $category !== $line->getCategory()) {
            $existing = $this->lines->findOneBy(['project' => $line->getProject(), 'category' => $category]);
            if ($existing && $existing !== $line) {
                throw BusinessRuleException::conflict('budget.duplicate_category', ['%category%' => $category]);
            }
            $line->setCategory($category);
        }
        if (null !== $plannedAmount) {
            $warning = $this->checkTotal($line->getProject(), $line, $plannedAmount);
            $line->setPlannedAmount($plannedAmount);
        }

        return ['line' => $line, 'warning' => $warning];
    }

    public function deleteLine(BudgetLine $line): void
    {
        if ($this->expenses->count(['budgetLine' => $line]) > 0) {
            throw BusinessRuleException::conflict('budget.line_has_expenses');
        }
        $this->entityManager->remove($line);
    }

    /**
     * Prévu, réalisé (dépenses validées uniquement) et écart, par ligne et pour le projet.
     *
     * @return array{project: array{totalBudget: string, planned: string, realized: string, variance: string, unallocated: string, consumptionRate: float, currency: string}, lines: list<array{id: ?int, category: string, planned: string, realized: string, variance: string, consumptionRate: float}>}
     */
    public function summary(Project $project): array
    {
        $realizedByLine = $this->expenses->validatedTotalsByLine($project);
        $lines = [];
        $planned = '0.00';
        $realized = '0.00';

        foreach ($this->lines->findForProject($project) as $line) {
            $lineRealized = Money::normalize($realizedByLine[$line->getId()] ?? '0');
            $lines[] = [
                'id' => $line->getId(),
                'category' => $line->getCategory(),
                'planned' => $line->getPlannedAmount(),
                'realized' => $lineRealized,
                // Écart = montant prévu − montant réalisé (§ 4.3)
                'variance' => Money::sub($line->getPlannedAmount(), $lineRealized),
                'consumptionRate' => Money::percent($lineRealized, $line->getPlannedAmount()),
            ];
            $planned = Money::add($planned, $line->getPlannedAmount());
            $realized = Money::add($realized, $lineRealized);
        }

        return [
            'project' => [
                'totalBudget' => $project->getTotalBudget(),
                'planned' => $planned,
                'realized' => $realized,
                'variance' => Money::sub($project->getTotalBudget(), $realized),
                'unallocated' => Money::sub($project->getTotalBudget(), $planned),
                'consumptionRate' => Money::percent($realized, $project->getTotalBudget()),
                'currency' => $project->getCurrency(),
            ],
            'lines' => $lines,
        ];
    }

    /**
     * La somme des lignes ne peut pas dépasser le budget total : bloquant si
     * BUDGET_LINES_STRICT=true, simple avertissement sinon (§ 4.1).
     *
     * @return array{code: string, parameters: array<string, string>}|null
     */
    private function checkTotal(Project $project, BudgetLine $line, string $newAmount): ?array
    {
        $total = Money::add($this->lines->sumPlanned($project, $line), $newAmount);
        if (Money::compare($total, $project->getTotalBudget()) <= 0) {
            return null;
        }

        $parameters = ['%total%' => $total, '%budget%' => $project->getTotalBudget()];
        if ($this->budgetLinesStrict) {
            throw new BusinessRuleException('budget.exceeds_total', $parameters);
        }

        return ['code' => 'budget.exceeds_total', 'parameters' => $parameters];
    }
}
