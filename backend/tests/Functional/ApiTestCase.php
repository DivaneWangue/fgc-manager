<?php

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Outils communs : connexion par rôle et appels JSON.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const string ADMIN = 'mc.tchoumi@family-green.org';
    protected const string MANAGER = 'jp.ndom@family-green.org';
    protected const string FIELD_AGENT = 'e.manka@family-green.org';
    protected const string FIELD_AGENT_2 = 'h.ngu@family-green.org';
    protected const string ACCOUNTANT = 'a.fopa@family-green.org';
    protected const string DONOR = 'a.mvondo@gcf.example';

    protected KernelBrowser $client;

    /** @var array<string, string> */
    private array $tokens = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    protected function token(string $email): string
    {
        if (!isset($this->tokens[$email])) {
            $this->client->jsonRequest('POST', '/api/v1/auth/login', ['email' => $email, 'password' => AppFixtures::PASSWORD]);
            $data = $this->json();
            self::assertArrayHasKey('token', $data, 'Login failed for '.$email);
            $this->tokens[$email] = $data['token'];
        }

        return $this->tokens[$email];
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    protected function api(string $method, string $uri, ?string $as = null, ?array $body = null): array
    {
        $headers = $as ? ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token($as)] : [];
        $this->client->jsonRequest($method, $uri, $body ?? [], $headers);

        return $this->json();
    }

    /** @return array<string, mixed> */
    protected function json(): array
    {
        $content = (string) $this->client->getResponse()->getContent();

        return '' === $content ? [] : (array) json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
    }

    protected function assertStatus(int $expected): void
    {
        self::assertSame($expected, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function projectId(string $code): int
    {
        return (int) $this->em()->getConnection()->fetchOne('SELECT id FROM project WHERE code = ?', [$code]);
    }
}
