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

/**
 * Immutable value object representing the current projected state of an identity.
 *
 * Constructed by IdentityProjector from events; never mutated directly.
 */
final class Identity
{
    /**
     * @param list<string> $emails
     */
    public function __construct(
        public readonly string $id,
        public readonly IdentityRole $role,
        public readonly IdentityStatus $status,
        public readonly ?string $displayName,
        public readonly ?string $primaryEmail,
        public readonly array $emails,
        public readonly ?string $supersededBy,
        public readonly DateTimeImmutable $createdAt,
        public readonly DateTimeImmutable $updatedAt,
    ) {}
}
