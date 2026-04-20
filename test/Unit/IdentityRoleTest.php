<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use Horde\Identity\IdentityRole;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentityRole::class)]
final class IdentityRoleTest extends TestCase
{
    public function testPrincipalBackingValue(): void
    {
        self::assertSame('principal', IdentityRole::Principal->value);
    }

    public function testCollaboratorBackingValue(): void
    {
        self::assertSame('collaborator', IdentityRole::Collaborator->value);
    }

    public function testFromBackingValue(): void
    {
        self::assertSame(IdentityRole::Principal, IdentityRole::from('principal'));
        self::assertSame(IdentityRole::Collaborator, IdentityRole::from('collaborator'));
    }

    public function testCaseCount(): void
    {
        self::assertCount(2, IdentityRole::cases());
    }
}
