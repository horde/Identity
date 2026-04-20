<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use DateTimeImmutable;
use Horde\Identity\Exception\IdentityNotFoundException;
use Horde\Identity\Identity;
use Horde\Identity\IdentityRepository;
use Horde\Identity\IdentityRole;
use Horde\Identity\IdentityStatus;
use Horde\Identity\InMemoryIdentityRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InMemoryIdentityRepository::class)]
final class InMemoryIdentityRepositoryTest extends TestCase
{
    private InMemoryIdentityRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new InMemoryIdentityRepository();
    }

    public function testImplementsInterface(): void
    {
        self::assertInstanceOf(IdentityRepository::class, $this->repo);
    }

    public function testSaveAndGet(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, 'Alice', 'a@x.com', ['a@x.com'], null, $now, $now);

        $this->repo->save($identity);
        $loaded = $this->repo->get('id-1');

        self::assertSame('id-1', $loaded->id);
        self::assertSame('Alice', $loaded->displayName);
    }

    public function testGetThrowsWhenNotFound(): void
    {
        $this->expectException(IdentityNotFoundException::class);
        $this->repo->get('nonexistent');
    }

    public function testExistsReturnsTrueForSaved(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, null, null, [], null, $now, $now);
        $this->repo->save($identity);

        self::assertTrue($this->repo->exists('id-1'));
    }

    public function testExistsReturnsFalseForMissing(): void
    {
        self::assertFalse($this->repo->exists('nonexistent'));
    }

    public function testDeleteRemovesIdentity(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, null, null, [], null, $now, $now);
        $this->repo->save($identity);

        $this->repo->delete('id-1');

        self::assertFalse($this->repo->exists('id-1'));
    }

    public function testDeleteNonexistentIsNoOp(): void
    {
        $this->repo->delete('nonexistent');
        self::assertFalse($this->repo->exists('nonexistent'));
    }

    public function testFindByPrimaryEmail(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, 'Alice', 'a@x.com', ['a@x.com'], null, $now, $now);
        $this->repo->save($identity);

        $found = $this->repo->findByEmail('a@x.com');
        self::assertNotNull($found);
        self::assertSame('id-1', $found->id);
    }

    public function testFindBySecondaryEmail(): void
    {
        $now = new DateTimeImmutable();
        $identity = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, 'Alice', 'a@x.com', ['a@x.com', 'b@x.com'], null, $now, $now);
        $this->repo->save($identity);

        $found = $this->repo->findByEmail('b@x.com');
        self::assertNotNull($found);
        self::assertSame('id-1', $found->id);
    }

    public function testFindByEmailReturnsNullWhenNotFound(): void
    {
        self::assertNull($this->repo->findByEmail('nobody@x.com'));
    }

    public function testSaveOverwritesPrevious(): void
    {
        $now = new DateTimeImmutable();
        $v1 = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, 'Alice', null, [], null, $now, $now);
        $v2 = new Identity('id-1', IdentityRole::Principal, IdentityStatus::Active, 'Alicia', null, [], null, $now, $now);

        $this->repo->save($v1);
        $this->repo->save($v2);

        self::assertSame('Alicia', $this->repo->get('id-1')->displayName);
    }
}
