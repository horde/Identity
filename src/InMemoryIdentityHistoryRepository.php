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

use DateTimeImmutable;
use Horde\Identity\Event\IdentityEvent;

final class InMemoryIdentityHistoryRepository implements IdentityHistoryRepository
{
    /** @var array<string, list<IdentityEvent>> */
    private array $events = [];

    public function append(IdentityEvent $event): void
    {
        $this->events[$event->identityId][] = $event;
    }

    public function getHistory(string $identityId): IdentityHistory
    {
        return new IdentityHistory($this->events[$identityId] ?? []);
    }

    public function getHistorySince(string $identityId, DateTimeImmutable $since): IdentityHistory
    {
        return $this->getHistory($identityId)->since($since);
    }
}
