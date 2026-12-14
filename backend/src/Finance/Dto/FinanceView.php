<?php

namespace App\Finance\Dto;

use App\Finance\Entity\BudgetLine;
use App\Finance\Entity\Expense;
use App\Finance\Entity\Revenue;
use App\Identity\Dto\UserView;
use App\Project\Dto\ProjectView;

final class FinanceView
{
    /** @return array<string, mixed> */
    public static function expense(Expense $expense): array
    {
        $receipt = $expense->getReceipt();

        return [
            'id' => $expense->getId(),
            'project' => ProjectView::summary($expense->getProject()),
            'budgetLine' => ['id' => $expense->getBudgetLine()->getId(), 'category' => $expense->getBudgetLine()->getCategory()],
            'activity' => $expense->getActivity() ? ['id' => $expense->getActivity()->getId(), 'title' => $expense->getActivity()->getTitle()] : null,
            'label' => $expense->getLabel(),
            'amount' => $expense->getAmount(),
            'currency' => $expense->getCurrency(),
            'category' => $expense->getCategory(),
            'date' => $expense->getDate()->format('Y-m-d'),
            'status' => $expense->getStatus(),
            'receipt' => $receipt ? ['id' => $receipt->getId(), 'fileName' => $receipt->getFileName()] : null,
            'createdBy' => UserView::summary($expense->getCreatedBy()),
            'submittedAt' => $expense->getSubmittedAt()?->format(\DATE_ATOM),
            'decidedBy' => UserView::summary($expense->getValidatedBy()),
            'decidedAt' => $expense->getValidatedAt()?->format(\DATE_ATOM),
            'rejectionReason' => $expense->getRejectionReason(),
            'createdAt' => $expense->getCreatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    public static function revenue(Revenue $revenue): array
    {
        return [
            'id' => $revenue->getId(),
            'project' => ProjectView::summary($revenue->getProject()),
            'amount' => $revenue->getAmount(),
            'currency' => $revenue->getCurrency(),
            'source' => $revenue->getSource(),
            'date' => $revenue->getDate()->format('Y-m-d'),
            'type' => $revenue->getType()->value,
            'recordedBy' => UserView::summary($revenue->getRecordedBy()),
            'createdAt' => $revenue->getCreatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    public static function budgetLine(BudgetLine $line): array
    {
        return [
            'id' => $line->getId(),
            'projectId' => $line->getProject()->getId(),
            'category' => $line->getCategory(),
            'plannedAmount' => $line->getPlannedAmount(),
        ];
    }
}
