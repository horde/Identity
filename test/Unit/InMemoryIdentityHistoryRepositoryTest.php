<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use DateTimeImmutable;
use Horde\Identity\Event\DisplayNameChanged;
use Horde\Identity\Event\EmailAdded;
use Horde\Identity\Event\IdentityCreated;
use Horde\Identity\IdentityHistoryRepository;
use Horde\Identity\IdentityRole;
use Horde\Identity\InMemoryIdentityHistoryRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryIdentityHistoryRepository::class)]
final class InMemoryIdentityHistoryRepositoryTest extends TestCase
{
    private InMemoryIdentityHistoryRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new InMemoryIdentityHistoryRepository();
    }

    public function testImplementsInterface(): void
    {
        self::assertInstanceOf(IdentityHistoryRepository::class, $this->repo);
    }

    public function testAppendAndGetHistory(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');

        $this->repo->append(new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', null, [], 'system', $t1));
        $this->repo->append(new DisplayNameChanged('id-1', 'Alice', 'Bob', 'actor', $t2));

        $history = $this->repo->getHistory('id-1');

        self::assertCount(2, $history);
        self::assertInstanceOf(IdentityCreated::class, $history->toArray()[0]);
        self::assertInstanceOf(DisplayNameChanged::class, $history->toArray()[1]);
    }

    public function testGetHistoryForUnknownReturnsEmpty(): void
    {
        $history = $this->repo->getHistory('nonexistent');
        self::assertCount(0, $history);
    }

    public function testGetHistorySinceFilters(): void
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');
        $t3 = new DateTimeImmutable('2026-01-01 12:00:00');

        $this->repo->append(new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', null, [], 'system', $t1));
        $this->repo->append(new DisplayNameChanged('id-1', 'Alice', 'Bob', 'actor', $t2));
        $this->repo->append(new EmailAdded('id-1', 'a@x.com', 'actor', $t3));

        $history = $this->repo->getHistorySince('id-1', new DateTimeImmutable('2026-01-01 11:30:00'));

        self::assertCount(1, $history);
        self::assertInstanceOf(EmailAdded::class, $history->toArray()[0]);
    }

    public function testEventsAreIsolatedByIdentityId(): void
    {
        $now = new DateTimeImmutable();
        $this->repo->append(new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', null, [], 'system', $now));
        $this->repo->append(new IdentityCreated('id-2', IdentityRole::Collaborator, 'Bob', null, [], 'system', $now));

        self::assertCount(1, $this->repo->getHistory('id-1'));
        self::assertCount(1, $this->repo->getHistory('id-2'));
    }
}
