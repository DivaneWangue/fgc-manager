<?php

namespace App\Tests\Unit;

use App\Beneficiary\Entity\AgeRange;
use App\Beneficiary\Entity\Beneficiary;
use App\Project\Entity\ProjectStatus;
use App\Shared\Http\Money;
use PHPUnit\Framework\TestCase;

final class BusinessRulesTest extends TestCase
{
    public function testNamesAreNormalizedForDeduplication(): void
    {
        self::assertSame(Beneficiary::normalizeName('Éloundou  N\'Goa'), Beneficiary::normalizeName("n'goa eloundou"));
        self::assertSame('699123456', Beneficiary::normalizePhone('+237 6 99 12 34 56'));
        self::assertSame('699123456', Beneficiary::normalizePhone('699123456'));
        self::assertNull(Beneficiary::normalizePhone(''));
    }

    public function testAgeRangeFromBirthDate(): void
    {
        $at = new \DateTimeImmutable('2026-06-01');
        self::assertSame(AgeRange::Under18, AgeRange::fromBirthDate(new \DateTimeImmutable('2010-01-01'), $at));
        self::assertSame(AgeRange::From18To35, AgeRange::fromBirthDate(new \DateTimeImmutable('2000-01-01'), $at));
        self::assertSame(AgeRange::Over60, AgeRange::fromBirthDate(new \DateTimeImmutable('1950-01-01'), $at));
    }

    public function testProjectStatusTransitions(): void
    {
        self::assertTrue(ProjectStatus::Planned->canBecome(ProjectStatus::InProgress));
        self::assertTrue(ProjectStatus::InProgress->canBecome(ProjectStatus::Completed));
        self::assertFalse(ProjectStatus::Planned->canBecome(ProjectStatus::Completed));
        self::assertFalse(ProjectStatus::Completed->canBecome(ProjectStatus::InProgress));
    }

    public function testMoneyHelpers(): void
    {
        self::assertSame('4500000.00', Money::sub('6000000', '1500000.00'));
        self::assertSame(25.0, Money::percent('1500000', '6000000'));
        self::assertSame(0.0, Money::percent('10', '0'));
        self::assertSame(1, Money::compare('10.01', '10'));
    }
}
