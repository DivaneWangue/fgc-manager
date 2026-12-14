<?php

namespace App\Tests\Functional;

/**
 * Permissions par rôle et règles AGR, bénéficiaires et synchronisation.
 */
final class AccessAndRulesTest extends ApiTestCase
{
    public function testDonorSeesOnlyFundedProjectsAndNoExpenses(): void
    {
        $projects = $this->api('GET', '/api/v1/projects', self::DONOR);
        self::assertSame(['FGC-2026-001'], array_column($projects['items'], 'code'));

        $this->api('GET', '/api/v1/expenses', self::DONOR);
        $this->assertStatus(403);

        $other = $this->projectId('FGC-2026-002');
        $this->api('GET', "/api/v1/projects/$other", self::DONOR);
        $this->assertStatus(403);

        $this->api('POST', '/api/v1/projects', self::DONOR, ['title' => 'x']);
        $this->assertStatus(403);
    }

    public function testFieldAgentSeesOnlyProjectsWithTheirActivities(): void
    {
        $projects = $this->api('GET', '/api/v1/projects', self::FIELD_AGENT);
        self::assertSame(['FGC-2026-001'], array_column($projects['items'], 'code'));

        $this->api('GET', '/api/v1/beneficiaries', self::ACCOUNTANT);
        $this->assertStatus(403);
    }

    public function testFieldAgentCannotRenameAnActivity(): void
    {
        $activityId = (int) $this->em()->getConnection()->fetchOne("SELECT id FROM activity WHERE title = 'Pépinière communautaire'");

        $this->api('PATCH', "/api/v1/activities/$activityId", self::FIELD_AGENT, ['progress' => 80]);
        $this->assertStatus(200);

        $this->api('PATCH', "/api/v1/activities/$activityId", self::FIELD_AGENT, ['title' => 'Autre']);
        $this->assertStatus(403);
    }

    public function testAdminGrantsAndRevokesDonorAccess(): void
    {
        $donor = $this->api('POST', '/api/v1/donors', self::ADMIN, ['name' => 'Fondation Test', 'type' => 'ngo', 'email' => 'contact@fondation-test.example']);
        $this->assertStatus(201);
        self::assertSame('none', $donor['access']);

        $this->api('POST', "/api/v1/donors/{$donor['id']}/access", self::MANAGER);
        $this->assertStatus(403);

        self::assertSame('invited', $this->api('POST', "/api/v1/donors/{$donor['id']}/access", self::ADMIN)['access']);
        self::assertQueuedEmailCount(1);
        self::assertSame('disabled', $this->api('DELETE', "/api/v1/donors/{$donor['id']}/access", self::ADMIN)['access']);
        self::assertSame('invited', $this->api('POST', "/api/v1/donors/{$donor['id']}/access", self::ADMIN)['access']);

        $withoutEmail = $this->api('POST', '/api/v1/donors', self::ADMIN, ['name' => 'Sans e-mail', 'type' => 'private']);
        $refused = $this->api('POST', "/api/v1/donors/{$withoutEmail['id']}/access", self::ADMIN);
        $this->assertStatus(422);
        self::assertSame('donor.email_required', $refused['error']['code']);
    }

    public function testSaleCannotExceedStockAndLowStockAlertsManagers(): void
    {
        $compost = (int) $this->em()->getConnection()->fetchOne("SELECT id FROM agr_product WHERE name = 'BioFerNa granulé'");

        $refused = $this->api('POST', '/api/v1/agr/sales', self::MANAGER, ['productId' => $compost, 'quantity' => 500, 'date' => '2026-06-20', 'zone' => 'Ouest']);
        $this->assertStatus(422);
        self::assertSame('agr.insufficient_stock', $refused['error']['code']);

        // 185 kg en stock, seuil 80 kg : vendre 110 kg fait passer sous le seuil
        $sale = $this->api('POST', '/api/v1/agr/sales', self::MANAGER, ['productId' => $compost, 'quantity' => 110, 'date' => '2026-06-20', 'zone' => 'Ouest']);
        $this->assertStatus(201);
        self::assertSame('198000.00', $sale['totalAmount']);
        self::assertTrue($sale['stock']['belowThreshold']);

        $notifications = $this->api('GET', '/api/v1/notifications', self::ADMIN);
        self::assertSame('stock_low', $notifications['items'][0]['type']);

        // L'animateur enregistre une production mais pas une vente
        $this->api('POST', '/api/v1/agr/sales', self::FIELD_AGENT, ['productId' => $compost, 'quantity' => 1, 'date' => '2026-06-20', 'zone' => 'Ouest']);
        $this->assertStatus(403);
        $this->api('POST', '/api/v1/agr/productions', self::FIELD_AGENT, ['productId' => $compost, 'quantity' => 50, 'date' => '2026-06-21', 'zone' => 'Ouest']);
        $this->assertStatus(201);
    }

    public function testBeneficiariesAreDeduplicatedAndCountedOnce(): void
    {
        $activityId = (int) $this->em()->getConnection()->fetchOne("SELECT id FROM activity WHERE title = 'Pépinière communautaire'");
        $person = ['lastName' => 'Ngono', 'firstName' => 'Brigitte', 'phone' => '+237 6 99 11 22 33', 'gender' => 'F'];

        $duplicate = $this->api('POST', '/api/v1/beneficiaries', self::FIELD_AGENT, $person);
        $this->assertStatus(200);
        self::assertTrue($duplicate['duplicate']);

        $before = $this->api('GET', '/api/v1/beneficiaries/stats', self::MANAGER)['peopleReached'];

        // Deuxième session avec une personne déjà venue et une nouvelle
        $session = $this->api('POST', "/api/v1/activities/$activityId/sessions", self::FIELD_AGENT, [
            'date' => '2026-06-25', 'location' => 'Mbankomo', 'theme' => 'Suivi',
            'beneficiaries' => [$person, ['lastName' => 'Abena', 'firstName' => 'Joseph', 'village' => 'Mbankomo', 'gender' => 'M', 'ageRange' => '18_35']],
        ]);
        $this->assertStatus(201);
        self::assertSame(2, $session['attendeesCount']);

        $stats = $this->api('GET', '/api/v1/beneficiaries/stats', self::MANAGER);
        self::assertSame($before + 1, $stats['peopleReached']);
    }

    public function testOfflineSyncIsIdempotentAndDetectsConflicts(): void
    {
        $activityId = (int) $this->em()->getConnection()->fetchOne("SELECT id FROM activity WHERE title = 'Pépinière communautaire'");
        $session = ['clientId' => '0193b6a4-7c1e-7d3f-9a2b-1c2d3e4f5a6b', 'activityId' => $activityId, 'date' => '2026-06-28', 'location' => 'Ebogo'];

        $first = $this->api('POST', '/api/v1/sync', self::FIELD_AGENT, ['sessions' => [$session]]);
        self::assertSame('created', $first['sessions'][0]['status']);

        // Renvoi de la version connue : mise à jour, pas de doublon
        $again = $this->api('POST', '/api/v1/sync', self::FIELD_AGENT, ['sessions' => [$session + ['theme' => 'Compostage', 'baseUpdatedAt' => $first['sessions'][0]['updatedAt']]]]);
        self::assertSame('updated', $again['sessions'][0]['status']);
        self::assertSame($first['sessions'][0]['id'], $again['sessions'][0]['id']);

        // Modification en ligne entre-temps : conflit conservé pour l'administrateur
        sleep(1);
        $this->api('PATCH', "/api/v1/sessions/{$first['sessions'][0]['id']}", self::MANAGER, ['theme' => 'Modifié en ligne']);
        $conflict = $this->api('POST', '/api/v1/sync', self::FIELD_AGENT, ['sessions' => [$session + ['theme' => 'Hors ligne', 'baseUpdatedAt' => $again['sessions'][0]['updatedAt']]]]);
        self::assertSame('conflict', $conflict['sessions'][0]['status']);

        $conflicts = $this->api('GET', '/api/v1/sync/conflicts', self::ADMIN);
        self::assertSame(1, $conflicts['meta']['total']);
        $this->api('POST', "/api/v1/sync/conflicts/{$conflicts['items'][0]['id']}/resolve", self::ADMIN, ['keep' => 'client']);
        $this->assertStatus(200);
        self::assertSame('Hors ligne', $this->api('GET', "/api/v1/sessions/{$first['sessions'][0]['id']}", self::ADMIN)['theme']);
    }

    public function testDashboardIsScopedAndComputed(): void
    {
        $dashboard = $this->api('GET', '/api/v1/dashboard', self::ADMIN);
        $this->assertStatus(200);
        self::assertSame(4, $dashboard['projects']['total']);
        self::assertSame('1890000.00', $dashboard['budget']['spent']);
        self::assertSame('128.60', $dashboard['hectaresReforested']);

        $donor = $this->api('GET', '/api/v1/dashboard', self::DONOR);
        self::assertSame(1, $donor['projects']['total']);
        self::assertArrayNotHasKey('pendingExpenses', $donor);
    }
}
