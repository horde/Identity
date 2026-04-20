<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use DateTimeImmutable;
use Horde\Identity\Event\DisplayNameChanged;
use Horde\Identity\Event\EmailAdded;
use Horde\Identity\Event\EmailRemoved;
use Horde\Identity\Event\IdentitiesMerged;
use Horde\Identity\Event\IdentityCreated;
use Horde\Identity\Event\IdentityRetired;
use Horde\Identity\Event\IdentityScrubbed;
use Horde\Identity\Event\PrimaryEmailChanged;
use Horde\Identity\Event\RoleChanged;
use Horde\Identity\Event\StatusChanged;
use Horde\Identity\Identity;
use Horde\Identity\IdentityHistory;
use Horde\Identity\IdentityProjector;
use Horde\Identity\IdentityRole;
use Horde\Identity\IdentityStatus;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentityProjector::class)]
final class IdentityProjectorTest extends TestCase
{
    private IdentityProjector $projector;

    protected function setUp(): void
    {
        $this->projector = new IdentityProjector();
    }

    public function testProjectFromSingleCreatedEvent(): void
    {
        $now = new DateTimeImmutable('2026-01-01 10:00:00');
        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', 'a@x.com', ['a@x.com'], 'system', $now),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame('id-1', $identity->id);
        self::assertSame(IdentityRole::Principal, $identity->role);
        self::assertSame(IdentityStatus::Active, $identity->status);
        self::assertSame('Alice', $identity->displayName);
        self::assertSame('a@x.com', $identity->primaryEmail);
        self::assertSame(['a@x.com'], $identity->emails);
        self::assertNull($identity->supersededBy);
        self::assertSame($now, $identity->createdAt);
        self::assertSame($now, $identity->updatedAt);
    }

    public function testProjectFullLifecycle(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');
        $t3 = new DateTimeImmutable('2026-01-01 12:00:00');
        $t4 = new DateTimeImmutable('2026-01-01 13:00:00');
        $t5 = new DateTimeImmutable('2026-01-01 14:00:00');
        $t6 = new DateTimeImmutable('2026-01-01 15:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Collaborator, null, null, [], 'system', $t1),
            new DisplayNameChanged('id-1', null, 'Alice', 'actor', $t2),
            new EmailAdded('id-1', 'a@x.com', 'actor', $t3),
            new PrimaryEmailChanged('id-1', null, 'a@x.com', 'actor', $t4),
            new RoleChanged('id-1', IdentityRole::Collaborator, IdentityRole::Principal, 'admin', $t5),
            new EmailAdded('id-1', 'b@x.com', 'actor', $t6),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame('Alice', $identity->displayName);
        self::assertSame('a@x.com', $identity->primaryEmail);
        self::assertSame(['a@x.com', 'b@x.com'], $identity->emails);
        self::assertSame(IdentityRole::Principal, $identity->role);
        self::assertSame(IdentityStatus::Active, $identity->status);
        self::assertSame($t1, $identity->createdAt);
        self::assertSame($t6, $identity->updatedAt);
    }

    public function testProjectWithEmailRemoval(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');
        $t3 = new DateTimeImmutable('2026-01-01 12:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', 'a@x.com', ['a@x.com', 'b@x.com'], 'system', $t1),
            new EmailRemoved('id-1', 'b@x.com', 'actor', $t2),
            new EmailAdded('id-1', 'c@x.com', 'actor', $t3),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame(['a@x.com', 'c@x.com'], $identity->emails);
    }

    public function testProjectWithStatusChange(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', null, [], 'system', $t1),
            new StatusChanged('id-1', IdentityStatus::Active, IdentityStatus::Suspended, 'admin', $t2),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame(IdentityStatus::Suspended, $identity->status);
    }

    public function testProjectScrubClearsPii(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', 'a@x.com', ['a@x.com', 'b@x.com'], 'system', $t1),
            new IdentityScrubbed('id-1', 'gdpr-bot', $t2),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame(IdentityStatus::Scrubbed, $identity->status);
        self::assertNull($identity->displayName);
        self::assertNull($identity->primaryEmail);
        self::assertSame([], $identity->emails);
        self::assertSame('id-1', $identity->id);
        self::assertSame(IdentityRole::Principal, $identity->role);
    }

    public function testProjectMergeAbsorbsEmails(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', 'a@x.com', ['a@x.com'], 'system', $t1),
            new IdentitiesMerged('id-1', ['id-2'], ['b@x.com', 'c@x.com'], null, 'admin', $t2),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame(['a@x.com', 'b@x.com', 'c@x.com'], $identity->emails);
        self::assertSame('Alice', $identity->displayName);
    }

    public function testProjectMergeAbsorbsDisplayNameWhenNull(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, null, null, [], 'system', $t1),
            new IdentitiesMerged('id-1', ['id-2'], [], 'Bob', 'admin', $t2),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame('Bob', $identity->displayName);
    }

    public function testProjectMergeKeepsExistingDisplayName(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', null, [], 'system', $t1),
            new IdentitiesMerged('id-1', ['id-2'], [], 'Bob', 'admin', $t2),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame('Alice', $identity->displayName);
    }

    public function testProjectRetireSetsSupersededBy(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-2', IdentityRole::Collaborator, 'Bob', 'b@x.com', ['b@x.com'], 'system', $t1),
            new IdentityRetired('id-2', 'id-1', 'admin', $t2),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame(IdentityStatus::Retired, $identity->status);
        self::assertSame('id-1', $identity->supersededBy);
        self::assertSame('Bob', $identity->displayName);
    }

    public function testProjectDuplicateEmailAddIsIdempotent(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $history = new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, null, null, ['a@x.com'], 'system', $t1),
            new EmailAdded('id-1', 'a@x.com', 'actor', $t2),
        ]);

        $identity = $this->projector->project($history);

        self::assertSame(['a@x.com'], $identity->emails);
    }

    public function testApplySingleEvent(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $identity = new Identity(
            id: 'id-1',
            role: IdentityRole::Principal,
            status: IdentityStatus::Active,
            displayName: 'Alice',
            primaryEmail: 'a@x.com',
            emails: ['a@x.com'],
            supersededBy: null,
            createdAt: $t1,
            updatedAt: $t1,
        );

        $updated = $this->projector->apply(
            $identity,
            new DisplayNameChanged('id-1', 'Alice', 'Alicia', 'actor', $t2),
        );

        self::assertSame('Alicia', $updated->displayName);
        self::assertSame($t2, $updated->updatedAt);
        self::assertSame('Alice', $identity->displayName);
    }

    public function testEmptyHistoryThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot project from empty history');
        $this->projector->project(new IdentityHistory([]));
    }

    public function testHistoryNotStartingWithCreatedThrows(): void
    {
        $history = new IdentityHistory([
            new DisplayNameChanged('id-1', null, 'Alice', 'actor', new DateTimeImmutable()),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('First event must be IdentityCreated');
        $this->projector->project($history);
    }

    public function testApplyIdentityCreatedToExistingThrows(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, null, null, [], null, $now, $now);

        $this->expectException(LogicException::class);
        $this->projector->apply(
            $identity,
            new IdentityCreated('id-1', IdentityRole::Principal, null, null, [], 'actor', $now),
        );
    }

    public function testApplyMismatchedIdentityIdThrows(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, null, null, [], null, $now, $now);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('does not match');
        $this->projector->apply(
            $identity,
            new DisplayNameChanged('id-WRONG', null, 'X', 'actor', $now),
        );
    }
}
