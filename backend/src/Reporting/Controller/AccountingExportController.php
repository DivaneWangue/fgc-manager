<?php

namespace App\Reporting\Controller;

use App\Finance\Entity\Expense;
use App\Finance\Entity\ExpenseStatus;
use App\Finance\Entity\Revenue;
use App\Reporting\Service\CsvExporter;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Http\ApiController;
use App\Shared\Http\Period;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Export comptable (§ 8, phase 5) : écritures validées d'une période au format
 * CSV, à importer dans la comptabilité générale.
 */
#[Route('/api/v1/exports/accounting', name: 'api_exports_accounting', methods: ['GET'])]
#[IsGranted(new Expression('is_granted("ROLE_ADMIN") or is_granted("ROLE_ACCOUNTANT")'))]
final class AccountingExportController extends ApiController
{
    public function __invoke(Request $request, AuditLogger $auditLogger): Response
    {
        $period = Period::fromRequest($request);
        $from = $period->from ?? new \DateTimeImmutable('first day of january this year');
        $to = $period->to ?? new \DateTimeImmutable('today');

        $expenses = $this->entityManager->createQueryBuilder()
            ->select('e', 'p', 'l')->from(Expense::class, 'e')->join('e.project', 'p')->join('e.budgetLine', 'l')
            ->where('e.status = :validated AND e.date BETWEEN :from AND :to')
            ->orderBy('e.date')
            ->setParameter('validated', ExpenseStatus::Validated->value)->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getResult();
        $revenues = $this->entityManager->createQueryBuilder()
            ->select('r', 'p')->from(Revenue::class, 'r')->join('r.project', 'p')
            ->where('r.date BETWEEN :from AND :to')
            ->orderBy('r.date')
            ->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getResult();

        $rows = [];
        foreach ($expenses as $e) {
            $rows[] = [$e->getDate()->format('Y-m-d'), 'D'.$e->getId(), $e->getProject()->getCode(), $e->getBudgetLine()->getCategory(), $e->getLabel(), $e->getAmount(), null, $e->getCurrency()];
        }
        foreach ($revenues as $r) {
            $rows[] = [$r->getDate()->format('Y-m-d'), 'R'.$r->getId(), $r->getProject()->getCode(), $r->getType()->value, $r->getSource(), null, $r->getAmount(), $r->getCurrency()];
        }
        usort($rows, static fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $auditLogger->log('export.accounting', after: ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]);
        $this->entityManager->flush();

        return CsvExporter::response(
            \sprintf('export-comptable-%s-%s.csv', $from->format('Ymd'), $to->format('Ymd')),
            ['date', 'piece', 'project', 'account', 'label', 'debit', 'credit', 'currency'],
            $rows,
        );
    }
}
