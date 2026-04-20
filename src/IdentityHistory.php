<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 *
 * @category Horde
 * @package  Identity
 * @author   Ralf Lang <ralf.lang@ralf-lang.de>
 * @license  http://www.horde.org/licenses/lgpl21 LGPL 2.1
 */

namespace Horde\Identity;

use ArrayIterator;
use Countable;
use DateTimeImmutable;
use Horde\Identity\Event\IdentityEvent;
use IteratorAggregate;

/**
 * Immutable, ordered collection of events for a single identity.
 *
 * Events are assumed to be ordered by occurredAt ascending.
 * Filtering methods return new instances.
 *
 * @implements IteratorAggregate<int, IdentityEvent>
 */
final class IdentityHistory implements IteratorAggregate, Countable
{
    /**
     * @param list<IdentityEvent> $events
     */
    public function __construct(
        private readonly array $events,
    ) {}

    /**
     * @return ArrayIterator<int, IdentityEvent>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->events);
    }

    public function count(): int
    {
        return count($this->events);
    }

    public function since(DateTimeImmutable $since): self
    {
        return new self(array_values(array_filter(
            $this->events,
            static fn(IdentityEvent $e): bool => $e->occurredAt >= $since,
        )));
    }

    /**
     * @param class-string<IdentityEvent> $eventClass
     */
    public function ofType(string $eventClass): self
    {
        return new self(array_values(array_filter(
            $this->events,
            static fn(IdentityEvent $e): bool => $e instanceof $eventClass,
        )));
    }

    /**
     * @return list<IdentityEvent>
     */
    public function toArray(): array
    {
        return $this->events;
    }
}
