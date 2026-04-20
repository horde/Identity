<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit\Event;

use DateTimeImmutable;
use Horde\Identity\Event\DisplayNameChanged;
use Horde\Identity\Event\EmailAdded;
use Horde\Identity\Event\EmailRemoved;
use Horde\Identity\Event\IdentitiesMerged;
use Horde\Identity\Event\IdentityCreated;
use Horde\Identity\Event\IdentityEvent;
use Horde\Identity\Event\IdentityRetired;
use Horde\Identity\Event\IdentityScrubbed;
use Horde\Identity\Event\PrimaryEmailChanged;
use Horde\Identity\Event\RoleChanged;
use Horde\Identity\Event\StatusChanged;
use Horde\Identity\IdentityRole;
use Horde\Identity\IdentityStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentityEvent::class)]
#[CoversClass(IdentityCreated::class)]
#[CoversClass(DisplayNameChanged::class)]
#[CoversClass(PrimaryEmailChanged::class)]
#[CoversClass(EmailAdded::class)]
#[CoversClass(EmailRemoved::class)]
#[CoversClass(RoleChanged::class)]
#[CoversClass(StatusChanged::class)]
#[CoversClass(IdentityScrubbed::class)]
#[CoversClass(IdentitiesMerged::class)]
#[CoversClass(IdentityRetired::class)]
final class IdentityEventHierarchyTest extends TestCase
{
    /**
     * @return array<string, array{IdentityEvent}>
     */
    public static function eventProvider(): array
    {
        $now = new DateTimeImmutable();

        return [
            'IdentityCreated' => [new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', 'a@x.com', ['a@x.com'], 'actor-1', $now)],
            'DisplayNameChanged' => [new DisplayNameChanged('id-1', 'Alice', 'Bob', 'actor-1', $now)],
            'PrimaryEmailChanged' => [new PrimaryEmailChanged('id-1', 'a@x.com', 'b@x.com', 'actor-1', $now)],
            'EmailAdded' => [new EmailAdded('id-1', 'c@x.com', 'actor-1', $now)],
            'EmailRemoved' => [new EmailRemoved('id-1', 'a@x.com', 'actor-1', $now)],
            'RoleChanged' => [new RoleChanged('id-1', IdentityRole::Principal, IdentityRole::Collaborator, 'actor-1', $now)],
            'StatusChanged' => [new StatusChanged('id-1', IdentityStatus::Active, IdentityStatus::Suspended, 'actor-1', $now)],
            'IdentityScrubbed' => [new IdentityScrubbed('id-1', 'actor-1', $now)],
            'IdentitiesMerged' => [new IdentitiesMerged('id-1', ['id-2'], ['b@x.com'], null, 'actor-1', $now)],
            'IdentityRetired' => [new IdentityRetired('id-2', 'id-1', 'actor-1', $now)],
        ];
    }

    #[DataProvider('eventProvider')]
    public function testAllEventsExtendBase(IdentityEvent $event): void
    {
        self::assertInstanceOf(IdentityEvent::class, $event);
    }

    #[DataProvider('eventProvider')]
    public function testAllEventsHaveBaseFields(IdentityEvent $event): void
    {
        self::assertNotEmpty($event->identityId);
        self::assertSame('actor-1', $event->actorId);
        self::assertInstanceOf(DateTimeImmutable::class, $event->occurredAt);
    }

    public function testIdentityRetiredHasDifferentIdentityId(): void
    {
        $event = new IdentityRetired('id-2', 'id-1', 'actor-1', new DateTimeImmutable());
        self::assertSame('id-2', $event->identityId);
        self::assertSame('id-1', $event->supersededBy);
    }
}
