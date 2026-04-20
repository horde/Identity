<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use DateTimeImmutable;
use Horde\Identity\Identity;
use Horde\Identity\IdentityRole;
use Horde\Identity\IdentityStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Identity::class)]
final class IdentityTest extends TestCase
{
    public function testConstructionWithAllFields(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity(
            id: 'abc-123',
            role: IdentityRole::Principal,
            status: IdentityStatus::Active,
            displayName: 'Alice',
            primaryEmail: 'alice@example.com',
            emails: ['alice@example.com', 'alice@work.com'],
            supersededBy: null,
            createdAt: $now,
            updatedAt: $now,
        );

        self::assertSame('abc-123', $identity->id);
        self::assertSame(IdentityRole::Principal, $identity->role);
        self::assertSame(IdentityStatus::Active, $identity->status);
        self::assertSame('Alice', $identity->displayName);
        self::assertSame('alice@example.com', $identity->primaryEmail);
        self::assertSame(['alice@example.com', 'alice@work.com'], $identity->emails);
        self::assertNull($identity->supersededBy);
        self::assertSame($now, $identity->createdAt);
        self::assertSame($now, $identity->updatedAt);
    }

    public function testNullableFieldsCanBeNull(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity(
            id: 'abc-123',
            role: IdentityRole::Collaborator,
            status: IdentityStatus::Active,
            displayName: null,
            primaryEmail: null,
            emails: [],
            supersededBy: null,
            createdAt: $now,
            updatedAt: $now,
        );

        self::assertNull($identity->displayName);
        self::assertNull($identity->primaryEmail);
        self::assertSame([], $identity->emails);
    }

    public function testRetiredIdentityHasSupersededBy(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity(
            id: 'old-id',
            role: IdentityRole::Principal,
            status: IdentityStatus::Retired,
            displayName: 'Alice',
            primaryEmail: 'alice@example.com',
            emails: ['alice@example.com'],
            supersededBy: 'new-id',
            createdAt: $now,
            updatedAt: $now,
        );

        self::assertSame(IdentityStatus::Retired, $identity->status);
        self::assertSame('new-id', $identity->supersededBy);
    }

    public function testScrubbedIdentityHasNoPii(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity(
            id: 'abc-123',
            role: IdentityRole::Principal,
            status: IdentityStatus::Scrubbed,
            displayName: null,
            primaryEmail: null,
            emails: [],
            supersededBy: null,
            createdAt: $now,
            updatedAt: $now,
        );

        self::assertSame(IdentityStatus::Scrubbed, $identity->status);
        self::assertNull($identity->displayName);
        self::assertNull($identity->primaryEmail);
        self::assertSame([], $identity->emails);
    }
}
