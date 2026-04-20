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
 * Records that one or more identities were merged into this one.
 *
 * The retired identities receive their own IdentityRetired events.
 */
final class IdentitiesMerged extends IdentityEvent
{
    /**
     * @param list<string> $retiredIdentityIds
     * @param list<string> $absorbedEmails
     */
    public function __construct(
        string $identityId,
        public readonly array $retiredIdentityIds,
        public readonly array $absorbedEmails,
        public readonly ?string $absorbedDisplayName,
        string $actorId,
        DateTimeImmutable $occurredAt,
    ) {
        parent::__construct($identityId, $actorId, $occurredAt);
    }
}
