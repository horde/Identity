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

/**
 * Stores and retrieves the event history for identities.
 *
 * This is optional — a deployment can use IdentityRepository alone.
 */
interface IdentityHistoryRepository
{
    public function append(IdentityEvent $event): void;

    public function getHistory(string $identityId): IdentityHistory;

    public function getHistorySince(string $identityId, DateTimeImmutable $since): IdentityHistory;
}
