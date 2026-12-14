<?php

namespace App\Tests\Integration;

use App\DataFixtures\AppFixtures;
use App\Identity\Repository\ApiTokenRepository;
use App\Identity\Repository\TwoFactorChallengeRepository;
use App\Identity\Repository\UserRepository;
use App\Identity\Service\AccountMailer;
use App\Identity\Service\AuthService;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Double authentification par email pour les comptes Administrateur et Financier (§ 4.8).
 */
final class TwoFactorTest extends KernelTestCase
{
    use MailerAssertionsTrait;

    public function testAdminMustEnterTheEmailedCode(): void
    {
        $auth = $this->authService(twoFactorEnabled: true);

        $step1 = $auth->login('mc.tchoumi@family-green.org', AppFixtures::PASSWORD, '127.0.0.1');
        self::assertTrue($step1['twoFactorRequired']);
        self::assertArrayNotHasKey('token', $step1);

        $email = self::getMailerMessage();
        self::assertNotNull($email);
        preg_match('/\b(\d{6})\b/', $email->getTextBody(), $match);

        try {
            $auth->verifyTwoFactor($step1['challengeId'], '000000' === $match[1] ? '111111' : '000000');
            self::fail('A wrong code must be refused');
        } catch (BusinessRuleException $exception) {
            self::assertSame('auth.invalid_code', $exception->translationKey);
        }

        $session = $auth->verifyTwoFactor($step1['challengeId'], $match[1]);
        self::assertSame(64, \strlen($session['token']));

        // Un code ne sert qu'une fois
        $this->expectException(BusinessRuleException::class);
        $auth->verifyTwoFactor($step1['challengeId'], $match[1]);
    }

    public function testProjectManagerDoesNotNeedTwoFactor(): void
    {
        $result = $this->authService(twoFactorEnabled: true)->login('jp.ndom@family-green.org', AppFixtures::PASSWORD, '127.0.0.1');

        self::assertArrayHasKey('token', $result);
    }

    private function authService(bool $twoFactorEnabled): AuthService
    {
        $container = static::getContainer();

        return new AuthService(
            $container->get(UserRepository::class),
            $container->get(ApiTokenRepository::class),
            $container->get(TwoFactorChallengeRepository::class),
            $container->get(UserPasswordHasherInterface::class),
            $container->get(EntityManagerInterface::class),
            $container->get(AccountMailer::class),
            $container->get(AuditLogger::class),
            $container->get('limiter.login'),
            $container->get('limiter.two_factor'),
            $twoFactorEnabled,
            12,
        );
    }
}
