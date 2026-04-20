<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use Horde\Identity\IdentityStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentityStatus::class)]
final class IdentityStatusTest extends TestCase
{
    public function testActiveBackingValue(): void
    {
        self::assertSame('active', IdentityStatus::Active->value);
    }

    public function testSuspendedBackingValue(): void
    {
        self::assertSame('suspended', IdentityStatus::Suspended->value);
    }

    public function testRetiredBackingValue(): void
    {
        self::assertSame('retired', IdentityStatus::Retired->value);
    }

    public function testScrubbedBackingValue(): void
    {
        self::assertSame('scrubbed', IdentityStatus::Scrubbed->value);
    }

    public function testFromBackingValue(): void
    {
        foreach (IdentityStatus::cases() as $case) {
            self::assertSame($case, IdentityStatus::from($case->value));
        }
    }

    public function testCaseCount(): void
    {
        self::assertCount(4, IdentityStatus::cases());
    }
}
