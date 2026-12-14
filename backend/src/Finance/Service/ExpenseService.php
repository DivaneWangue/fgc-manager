<?php

namespace App\Finance\Service;

use App\Activity\Entity\Activity;
use App\Finance\Entity\BudgetLine;
use App\Finance\Entity\Expense;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use App\Project\Entity\Project;
use App\Shared\Attachment\Entity\Attachment;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Notification\Service\Notifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Circuit des dépenses (§ 4.3) : brouillon → soumise → validée ou rejetée.
 */
final readonly class ExpenseService
{
    public function __construct(
        #[Target('expense')]
        private WorkflowInterface $workflow,
        private EntityManagerInterface $entityManager,
        private AuditLogger $auditLogger,
        private Notifier $notifier,
        private UserRepository $users,
    ) {
    }

    public function create(Project $project, BudgetLine $line, string $label, string $amount, \DateTimeImmutable $date, ?Activity $activity, ?string $category, User $user): Expense
    {
        $this->checkConsistency($project, $line, $activity);

        $expense = new Expense($project, $line, $label, $amount, $date, $user);
        $expense->setActivity($activity);
        $expense->setCategory($category ?? $line->getCategory());
        $this->entityManager->persist($expense);

        return $expense;
    }

    public function checkConsistency(Project $project, BudgetLine $line, ?Activity $activity): void
    {
        if ($line->getProject() !== $project) {
            throw new BusinessRuleException('expense.line_not_in_project');
        }
        if ($activity && $activity->getProject() !== $project) {
            throw new BusinessRuleException('expense.activity_not_in_project');
        }
    }

    /** Le justificatif est rattaché à la dépense elle-même. */
    public function attachReceipt(Expense $expense, Attachment $receipt): void
    {
        if ('expense' !== $receipt->getEntityType() || $receipt->getEntityId() !== $expense->getId()) {
            throw new BusinessRuleException('expense.receipt_mismatch');
        }
        $expense->setReceipt($receipt);
    }

    /** Une dépense sans justificatif ne peut pas être soumise. */
    public function submit(Expense $expense): void
    {
        if (null === $expense->getReceipt()) {
            throw new BusinessRuleException('expense.receipt_required');
        }
        $this->apply($expense, 'submit');
        $expense->markSubmitted();
        $this->auditLogger->log('expense.submitted', $expense, after: ['amount' => $expense->getAmount()]);

        $this->notifier->notify(
            $this->users->findActiveByRoles(Role::Accountant),
            'expense_submitted',
            ['%label%' => $expense->getLabel(), '%amount%' => self::format($expense), '%project%' => $expense->getProject()->getCode()],
            ['expenseId' => $expense->getId()],
        );
    }

    /** Validation : Financier ou Administrateur, tracée dans le journal d'audit. */
    public function validate(Expense $expense, User $by): void
    {
        $this->apply($expense, 'validate');
        $expense->recordDecision($by);
        $this->auditLogger->log('expense.validated', $expense, ['status' => 'submitted'], ['status' => 'validated', 'amount' => $expense->getAmount()]);
        $this->notifyAuthor($expense, 'expense_validated');
    }

    /** Un rejet exige un motif. */
    public function reject(Expense $expense, User $by, string $reason): void
    {
        if ('' === trim($reason)) {
            throw new BusinessRuleException('expense.reason_required');
        }
        $this->apply($expense, 'reject');
        $expense->recordDecision($by, trim($reason));
        $this->auditLogger->log('expense.rejected', $expense, ['status' => 'submitted'], ['status' => 'rejected', 'reason' => trim($reason)]);
        $this->notifyAuthor($expense, 'expense_rejected', ['%reason%' => trim($reason)]);
    }

    /** Une dépense rejetée repasse en brouillon pour être corrigée. */
    public function reopen(Expense $expense): void
    {
        $this->apply($expense, 'reopen');
    }

    private function apply(Expense $expense, string $transition): void
    {
        if (!$this->workflow->can($expense, $transition)) {
            throw new BusinessRuleException('expense.invalid_transition', ['%status%' => $expense->getStatus(), '%transition%' => $transition]);
        }
        $this->workflow->apply($expense, $transition);
    }

    /**
     * @param array<string, scalar> $parameters
     */
    private function notifyAuthor(Expense $expense, string $type, array $parameters = []): void
    {
        if ($expense->getCreatedBy()) {
            $this->notifier->notify(
                [$expense->getCreatedBy()],
                $type,
                $parameters + ['%label%' => $expense->getLabel(), '%amount%' => self::format($expense)],
                ['expenseId' => $expense->getId()],
            );
        }
    }

    private static function format(Expense $expense): string
    {
        return number_format((float) $expense->getAmount(), 0, ',', ' ').' '.$expense->getCurrency();
    }
}
