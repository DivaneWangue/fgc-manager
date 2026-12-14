<?php

namespace App\Tests\Functional;

use App\Reporting\Message\GenerateReport;
use App\Reporting\Message\GenerateReportHandler;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Parcours clé du § 9 : création projet → activité → dépense → validation → rapport.
 */
final class ProjectToReportJourneyTest extends ApiTestCase
{
    public function testFullJourney(): void
    {
        // 1. Le chef de projet crée un projet : code généré automatiquement
        $project = $this->api('POST', '/api/v1/projects', self::MANAGER, [
            'title' => 'Reboisement du bassin du Nyong',
            'startDate' => '2026-03-01',
            'endDate' => '2026-12-31',
            'totalBudget' => 10000000,
            'region' => 'Centre',
            'donorId' => (int) $this->em()->getConnection()->fetchOne("SELECT id FROM donor WHERE name = 'Union Européenne'"),
        ]);
        $this->assertStatus(201);
        self::assertSame('FGC-2026-005', $project['code']);
        self::assertSame('planned', $project['status']);
        $projectId = $project['id'];

        // Le bailleur rattaché reçoit un compte avec mot de passe temporaire
        self::assertQueuedEmailCount(1);

        // 2. Lignes budgétaires : leur somme ne peut pas dépasser le budget
        $line = $this->api('POST', "/api/v1/projects/$projectId/budget-lines", self::MANAGER, ['category' => 'Équipement', 'plannedAmount' => 6000000]);
        $this->assertStatus(201);
        $refused = $this->api('POST', "/api/v1/projects/$projectId/budget-lines", self::MANAGER, ['category' => 'Transport', 'plannedAmount' => 5000000]);
        $this->assertStatus(422);
        self::assertSame('budget.exceeds_total', $refused['error']['code']);

        // 3. Activité confiée à un animateur
        $fieldAgentId = (int) $this->em()->getConnection()->fetchOne('SELECT id FROM app_user WHERE email = ?', [self::FIELD_AGENT]);
        $activity = $this->api('POST', "/api/v1/projects/$projectId/activities", self::MANAGER, [
            'title' => 'Plantation de 5 000 arbres', 'responsibleId' => $fieldAgentId,
        ]);
        $this->assertStatus(201);

        // 4. L'animateur saisit une dépense : pas de soumission sans justificatif
        $expense = $this->api('POST', '/api/v1/expenses', self::FIELD_AGENT, [
            'projectId' => $projectId, 'budgetLineId' => $line['id'], 'activityId' => $activity['id'],
            'label' => 'Achat de plants', 'amount' => 1500000, 'date' => '2026-04-10',
        ]);
        $this->assertStatus(201);
        self::assertSame('draft', $expense['status']);

        $noReceipt = $this->api('POST', "/api/v1/expenses/{$expense['id']}/submit", self::FIELD_AGENT);
        $this->assertStatus(422);
        self::assertSame('expense.receipt_required', $noReceipt['error']['code']);

        $this->uploadReceipt($expense['id'], self::FIELD_AGENT);
        $submitted = $this->api('POST', "/api/v1/expenses/{$expense['id']}/submit", self::FIELD_AGENT);
        $this->assertStatus(200);
        self::assertSame('submitted', $submitted['status']);

        // 5. Seul le financier (ou l'admin) valide ; la dépense soumise ne compte pas encore
        $budget = $this->api('GET', "/api/v1/projects/$projectId/budget", self::MANAGER);
        self::assertSame('0.00', $budget['project']['realized']);

        $this->api('POST', "/api/v1/expenses/{$expense['id']}/validate", self::MANAGER);
        $this->assertStatus(403);

        $validated = $this->api('POST', "/api/v1/expenses/{$expense['id']}/validate", self::ACCOUNTANT);
        $this->assertStatus(200);
        self::assertSame('validated', $validated['status']);

        // Écart recalculé : 6 000 000 − 1 500 000
        $budget = $this->api('GET', "/api/v1/projects/$projectId/budget", self::ACCOUNTANT);
        self::assertSame('1500000.00', $budget['lines'][0]['realized']);
        self::assertSame('4500000.00', $budget['lines'][0]['variance']);

        // Validation tracée dans le journal d'audit, auteur notifié
        $audit = $this->api('GET', "/api/v1/audit-logs?action=expense.validated&entityId={$expense['id']}", self::ADMIN);
        self::assertSame(1, $audit['meta']['total']);
        $notifications = $this->api('GET', '/api/v1/notifications', self::FIELD_AGENT);
        self::assertSame('expense_validated', $notifications['items'][0]['type']);

        // 6. Un projet avec dépense validée ne peut pas être supprimé
        $deleted = $this->api('DELETE', "/api/v1/projects/$projectId", self::ADMIN);
        $this->assertStatus(409);
        self::assertSame('project.has_validated_expenses', $deleted['error']['code']);

        // 7. Rapport financier : génération (asynchrone), validation, visible du bailleur
        $report = $this->api('POST', '/api/v1/reports', self::ACCOUNTANT, [
            'type' => 'financial', 'projectId' => $projectId, 'periodStart' => '2026-01-01', 'periodEnd' => '2026-12-31',
        ]);
        $this->assertStatus(202);
        self::assertSame('generating', $report['status']);

        static::getContainer()->get(GenerateReportHandler::class)(new GenerateReport($report['id']));
        $report = $this->api('GET', "/api/v1/reports/{$report['id']}", self::ACCOUNTANT);
        self::assertSame('draft', $report['status']);
        self::assertTrue($report['hasFile']);

        $this->client->request('GET', "/api/v1/reports/{$report['id']}/download", server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token(self::ACCOUNTANT)]);
        $this->assertStatus(200);

        $this->api('POST', "/api/v1/reports/{$report['id']}/validate", self::ACCOUNTANT);
        $this->assertStatus(403);
        $this->api('POST', "/api/v1/reports/{$report['id']}/validate", self::ADMIN);
        $this->assertStatus(200);
    }

    public function testProjectCannotBeCompletedWithOpenActivities(): void
    {
        $projectId = $this->projectId('FGC-2026-001');

        $data = $this->api('POST', "/api/v1/projects/$projectId/status", self::ADMIN, ['status' => 'completed']);

        $this->assertStatus(422);
        self::assertSame('project.open_activities', $data['error']['code']);
    }

    public function testRejectionRequiresAReason(): void
    {
        $expenseId = (int) $this->em()->getConnection()->fetchOne("SELECT id FROM expense WHERE status = 'submitted' LIMIT 1");

        $this->api('POST', "/api/v1/expenses/$expenseId/reject", self::ACCOUNTANT, ['reason' => '']);
        $this->assertStatus(422);

        $rejected = $this->api('POST', "/api/v1/expenses/$expenseId/reject", self::ACCOUNTANT, ['reason' => 'Facture illisible']);
        $this->assertStatus(200);
        self::assertSame('rejected', $rejected['status']);
        self::assertSame('Facture illisible', $rejected['rejectionReason']);
    }

    private function uploadReceipt(int $expenseId, string $as): void
    {
        $path = tempnam(sys_get_temp_dir(), 'receipt');
        file_put_contents($path, '%PDF-1.4 test');

        $this->client->request(
            'POST',
            "/api/v1/expenses/$expenseId/receipt",
            files: ['file' => new UploadedFile($path, 'facture.pdf', 'application/pdf', test: true)],
            server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token($as)],
        );
        $this->assertStatus(200);
    }
}
