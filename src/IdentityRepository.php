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

use Horde\Identity\Exception\IdentityNotFoundException;

/**
 * Stores and retrieves the current projected state of identities.
 */
interface IdentityRepository
{
    /**
     * @throws IdentityNotFoundException
     */
    public function get(string $id): Identity;

    public function save(Identity $identity): void;

    public function delete(string $id): void;

    public function exists(string $id): bool;

    public function findByEmail(string $email): ?Identity;

    /** @return list<Identity> */
    public function findSupersededBy(string $identityId): array;
}
