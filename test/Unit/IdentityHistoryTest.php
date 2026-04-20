<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use DateTimeImmutable;
use Horde\Identity\Event\DisplayNameChanged;
use Horde\Identity\Event\EmailAdded;
use Horde\Identity\Event\IdentityCreated;
use Horde\Identity\Event\IdentityEvent;
use Horde\Identity\IdentityHistory;
use Horde\Identity\IdentityRole;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentityHistory::class)]
final class IdentityHistoryTest extends TestCase
{
    private function createHistory(): IdentityHistory
    {
        $t1 = new DateTimeImmutable('2026-01-01 10:00:00');
        $t2 = new DateTimeImmutable('2026-01-01 11:00:00');
        $t3 = new DateTimeImmutable('2026-01-01 12:00:00');

        return new IdentityHistory([
            new IdentityCreated('id-1', IdentityRole::Principal, 'Alice', 'a@x.com', ['a@x.com'], 'actor', $t1),
            new DisplayNameChanged('id-1', 'Alice', 'Bob', 'actor', $t2),
            new EmailAdded('id-1', 'b@x.com', 'actor', $t3),
        ]);
    }

    public function testCountReturnsEventCount(): void
    {
        self::assertCount(3, $this->createHistory());
    }

    public function testEmptyHistory(): void
    {
        $history = new IdentityHistory([]);
        self::assertCount(0, $history);
        self::assertSame([], $history->toArray());
    }

    public function testIteration(): void
    {
        $history = $this->createHistory();
        $events = [];
        foreach ($history as $event) {
            $events[] = $event;
        }
        self::assertCount(3, $events);
        self::assertInstanceOf(IdentityCreated::class, $events[0]);
        self::assertInstanceOf(DisplayNameChanged::class, $events[1]);
        self::assertInstanceOf(EmailAdded::class, $events[2]);
    }

    public function testToArrayReturnsAllEvents(): void
    {
        $history = $this->createHistory();
        $array = $history->toArray();
        self::assertCount(3, $array);
        self::assertContainsOnlyInstancesOf(IdentityEvent::class, $array);
    }

    public function testSinceFiltersEvents(): void
    {
        $history = $this->createHistory();
        $filtered = $history->since(new DateTimeImmutable('2026-01-01 11:00:00'));

        self::assertCount(2, $filtered);
        self::assertInstanceOf(DisplayNameChanged::class, $filtered->toArray()[0]);
        self::assertInstanceOf(EmailAdded::class, $filtered->toArray()[1]);
    }

    public function testSinceReturnsNewInstance(): void
    {
        $history = $this->createHistory();
        $filtered = $history->since(new DateTimeImmutable('2026-01-01 11:00:00'));

        self::assertNotSame($history, $filtered);
        self::assertCount(3, $history);
    }

    public function testOfTypeFiltersEvents(): void
    {
        $history = $this->createHistory();
        $filtered = $history->ofType(DisplayNameChanged::class);

        self::assertCount(1, $filtered);
        self::assertInstanceOf(DisplayNameChanged::class, $filtered->toArray()[0]);
    }

    public function testOfTypeReturnsNewInstance(): void
    {
        $history = $this->createHistory();
        $filtered = $history->ofType(DisplayNameChanged::class);

        self::assertNotSame($history, $filtered);
        self::assertCount(3, $history);
    }

    public function testChainingFilters(): void
    {
        $history = $this->createHistory();
        $filtered = $history
            ->since(new DateTimeImmutable('2026-01-01 11:00:00'))
            ->ofType(EmailAdded::class);

        self::assertCount(1, $filtered);
        self::assertInstanceOf(EmailAdded::class, $filtered->toArray()[0]);
    }
}
