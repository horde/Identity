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

final class InMemoryIdentityRepository implements IdentityRepository
{
    /** @var array<string, Identity> */
    private array $identities = [];

    public function get(string $id): Identity
    {
        if (!isset($this->identities[$id])) {
            throw new IdentityNotFoundException($id);
        }

        return $this->identities[$id];
    }

    public function save(Identity $identity): void
    {
        $this->identities[$identity->id] = $identity;
    }

    public function delete(string $id): void
    {
        unset($this->identities[$id]);
    }

    public function exists(string $id): bool
    {
        return isset($this->identities[$id]);
    }

    public function findByEmail(string $email): ?Identity
    {
        foreach ($this->identities as $identity) {
            if ($identity->primaryEmail === $email || in_array($email, $identity->emails, true)) {
                return $identity;
            }
        }

        return null;
    }

    /** @return list<Identity> */
    public function findSupersededBy(string $identityId): array
    {
        $result = [];
        foreach ($this->identities as $identity) {
            if ($identity->supersededBy === $identityId) {
                $result[] = $identity;
            }
        }

        return $result;
    }
}
