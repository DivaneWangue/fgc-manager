<?php

namespace App\Tests\Functional;

final class AuthTest extends ApiTestCase
{
    public function testLoginReturnsATokenAndProfile(): void
    {
        $data = $this->api('POST', '/api/v1/auth/login', body: ['email' => self::MANAGER, 'password' => 'FgcDemo2026!']);

        $this->assertStatus(200);
        self::assertSame(64, \strlen($data['token']));
        self::assertSame('chef_projet', $data['user']['role']);

        $me = $this->api('GET', '/api/v1/auth/me', self::MANAGER);
        self::assertSame('Jean-Pierre', $me['firstName']);
    }

    public function testWrongPasswordIsRejected(): void
    {
        $data = $this->api('POST', '/api/v1/auth/login', body: ['email' => self::MANAGER, 'password' => 'wrong']);

        $this->assertStatus(401);
        self::assertSame('auth.invalid_credentials', $data['error']['code']);
    }

    public function testApiRequiresAToken(): void
    {
        $this->api('GET', '/api/v1/projects');
        $this->assertStatus(401);

        $this->client->jsonRequest('GET', '/api/v1/projects', [], ['HTTP_AUTHORIZATION' => 'Bearer invalid']);
        $this->assertStatus(401);
    }

    public function testPublicOverviewIsReadableWithoutLogin(): void
    {
        $overview = $this->api('GET', '/api/v1/public/overview');
        $this->assertStatus(200);
        self::assertSame(4, $overview['dashboard']['projects']['total']);
        self::assertCount(4, $overview['projects']);
        // Ni éléments internes ni données personnelles
        self::assertArrayNotHasKey('pendingExpenses', $overview['dashboard']);
        self::assertArrayNotHasKey('manager', $overview['projects'][0]);

        // Le reste de l'API exige toujours une connexion
        $this->api('GET', '/api/v1/dashboard');
        $this->assertStatus(401);
    }

    public function testErrorsAreTranslatedInTheUserLanguage(): void
    {
        $this->api('PATCH', '/api/v1/auth/me', self::MANAGER, ['locale' => 'en']);
        $data = $this->api('POST', '/api/v1/projects/999999/status', self::MANAGER, ['status' => 'completed']);

        $this->assertStatus(404);
        self::assertSame('Resource not found.', $data['error']['message']);
    }

    public function testLogoutRevokesTheToken(): void
    {
        $token = $this->token(self::ACCOUNTANT);
        $this->api('POST', '/api/v1/auth/logout', self::ACCOUNTANT);
        $this->assertStatus(204);

        $this->client->jsonRequest('GET', '/api/v1/auth/me', [], ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        $this->assertStatus(401);
    }

    public function testOnlyAdminManagesUsers(): void
    {
        $this->api('GET', '/api/v1/users', self::MANAGER);
        $this->assertStatus(403);

        $created = $this->api('POST', '/api/v1/users', self::ADMIN, [
            'firstName' => 'Nadia', 'lastName' => 'Bella', 'email' => 'n.bella@family-green.org', 'role' => 'animateur',
        ]);
        $this->assertStatus(201);
        self::assertTrue($created['mustChangePassword']);
        self::assertQueuedEmailCount(1);
    }

    public function testAdminSetsAProfilePhoto(): void
    {
        $photo = 'data:image/jpeg;base64,'.base64_encode('fake-jpeg');
        $created = $this->api('POST', '/api/v1/users', self::ADMIN, [
            'firstName' => 'Paul', 'lastName' => 'Essomba', 'email' => 'p.essomba@family-green.org', 'role' => 'animateur', 'avatar' => $photo,
        ]);
        $this->assertStatus(201);
        self::assertSame($photo, $created['avatar']);

        // Autre chose qu'une image : refusé
        $this->api('PATCH', '/api/v1/users/'.$created['id'], self::ADMIN, ['avatar' => 'data:text/html;base64,PHNjcmlwdD4=']);
        $this->assertStatus(422);

        // Chaîne vide : la photo est retirée
        $updated = $this->api('PATCH', '/api/v1/users/'.$created['id'], self::ADMIN, ['avatar' => '']);
        $this->assertStatus(200);
        self::assertNull($updated['avatar']);
    }
}
