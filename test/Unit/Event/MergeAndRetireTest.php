<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit\Event;

use DateTimeImmutable;
use Horde\Identity\Event\IdentitiesMerged;
use Horde\Identity\Event\IdentityRetired;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentitiesMerged::class)]
#[CoversClass(IdentityRetired::class)]
final class MergeAndRetireTest extends TestCase
{
    public function testMergedEventFields(): void
    {
        $now = new DateTimeImmutable();
        $event = new IdentitiesMerged(
            identityId: 'survivor-id',
            retiredIdentityIds: ['old-1', 'old-2'],
            absorbedEmails: ['old1@x.com', 'old2@x.com'],
            absorbedDisplayName: 'Old Name',
            actorId: 'admin',
            occurredAt: $now,
        );

        self::assertSame('survivor-id', $event->identityId);
        self::assertSame(['old-1', 'old-2'], $event->retiredIdentityIds);
        self::assertSame(['old1@x.com', 'old2@x.com'], $event->absorbedEmails);
        self::assertSame('Old Name', $event->absorbedDisplayName);
    }

    public function testMergedEventWithNullDisplayName(): void
    {
        $event = new IdentitiesMerged(
            identityId: 'survivor-id',
            retiredIdentityIds: ['old-1'],
            absorbedEmails: [],
            absorbedDisplayName: null,
            actorId: 'admin',
            occurredAt: new DateTimeImmutable(),
        );

        self::assertNull($event->absorbedDisplayName);
        self::assertSame([], $event->absorbedEmails);
    }

    public function testRetiredEventFields(): void
    {
        $now = new DateTimeImmutable();
        $event = new IdentityRetired(
            identityId: 'old-1',
            supersededBy: 'survivor-id',
            actorId: 'admin',
            occurredAt: $now,
        );

        self::assertSame('old-1', $event->identityId);
        self::assertSame('survivor-id', $event->supersededBy);
        self::assertSame('admin', $event->actorId);
    }
}
