<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit\Event;

use DateTimeImmutable;
use Horde\Identity\Event\IdentityCreated;
use Horde\Identity\IdentityRole;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentityCreated::class)]
final class IdentityCreatedTest extends TestCase
{
    public function testAllFieldsAccessible(): void
    {
        $now = new DateTimeImmutable();
        $event = new IdentityCreated(
            identityId: 'id-1',
            role: IdentityRole::Principal,
            displayName: 'Alice',
            primaryEmail: 'alice@example.com',
            emails: ['alice@example.com', 'alice@work.com'],
            actorId: 'system',
            occurredAt: $now,
        );

        self::assertSame('id-1', $event->identityId);
        self::assertSame(IdentityRole::Principal, $event->role);
        self::assertSame('Alice', $event->displayName);
        self::assertSame('alice@example.com', $event->primaryEmail);
        self::assertSame(['alice@example.com', 'alice@work.com'], $event->emails);
        self::assertSame('system', $event->actorId);
        self::assertSame($now, $event->occurredAt);
    }

    public function testNullableFieldsCanBeNull(): void
    {
        $event = new IdentityCreated(
            identityId: 'id-1',
            role: IdentityRole::Collaborator,
            displayName: null,
            primaryEmail: null,
            emails: [],
            actorId: 'system',
            occurredAt: new DateTimeImmutable(),
        );

        self::assertNull($event->displayName);
        self::assertNull($event->primaryEmail);
        self::assertSame([], $event->emails);
    }
}
