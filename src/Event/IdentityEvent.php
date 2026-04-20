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

namespace Horde\Identity\Event;

use DateTimeImmutable;

/**
 * Base class for all identity domain events.
 *
 * Each event records a mutation that happened to an identity.
 * The consuming application decides which events are valid;
 * this package only provides the event types and projection logic.
 */
abstract class IdentityEvent
{
    public function __construct(
        public readonly string $identityId,
        public readonly string $actorId,
        public readonly DateTimeImmutable $occurredAt,
    ) {}
}
