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

use Horde\Identity\Event\DisplayNameChanged;
use Horde\Identity\Event\EmailAdded;
use Horde\Identity\Event\EmailRemoved;
use Horde\Identity\Event\IdentitiesMerged;
use Horde\Identity\Event\IdentityCreated;
use Horde\Identity\Event\IdentityEvent;
use Horde\Identity\Event\IdentityRetired;
use Horde\Identity\Event\IdentityScrubbed;
use Horde\Identity\Event\PrimaryEmailChanged;
use Horde\Identity\Event\RoleChanged;
use Horde\Identity\Event\StatusChanged;
use InvalidArgumentException;
use LogicException;

/**
 * Builds an Identity value object by folding events.
 */
final class IdentityProjector
{
    /**
     * @throws InvalidArgumentException if history is empty or doesn't start with IdentityCreated
     */
    public function project(IdentityHistory $history): Identity
    {
        $events = $history->toArray();

        if ($events === []) {
            throw new InvalidArgumentException('Cannot project from empty history');
        }

        $first = $events[0];
        if (!$first instanceof IdentityCreated) {
            throw new InvalidArgumentException('First event must be IdentityCreated');
        }

        $identity = new Identity(
            id: $first->identityId,
            role: $first->role,
            status: IdentityStatus::Active,
            displayName: $first->displayName,
            primaryEmail: $first->primaryEmail,
            emails: $first->emails,
            supersededBy: null,
            createdAt: $first->occurredAt,
            updatedAt: $first->occurredAt,
        );

        for ($i = 1, $count = count($events); $i < $count; $i++) {
            $identity = $this->apply($identity, $events[$i]);
        }

        return $identity;
    }

    /**
     * @throws InvalidArgumentException if identityId doesn't match
     * @throws LogicException if event is IdentityCreated (cannot re-create)
     */
    public function apply(Identity $current, IdentityEvent $event): Identity
    {
        if ($event->identityId !== $current->id) {
            throw new InvalidArgumentException(sprintf(
                'Event identityId "%s" does not match Identity id "%s"',
                $event->identityId,
                $current->id,
            ));
        }

        return match (true) {
            $event instanceof IdentityCreated => throw new LogicException('Cannot apply IdentityCreated to existing Identity'),
            $event instanceof DisplayNameChanged => $this->applyDisplayNameChanged($current, $event),
            $event instanceof PrimaryEmailChanged => $this->applyPrimaryEmailChanged($current, $event),
            $event instanceof EmailAdded => $this->applyEmailAdded($current, $event),
            $event instanceof EmailRemoved => $this->applyEmailRemoved($current, $event),
            $event instanceof RoleChanged => $this->applyRoleChanged($current, $event),
            $event instanceof StatusChanged => $this->applyStatusChanged($current, $event),
            $event instanceof IdentityScrubbed => $this->applyIdentityScrubbed($current, $event),
            $event instanceof IdentitiesMerged => $this->applyIdentitiesMerged($current, $event),
            $event instanceof IdentityRetired => $this->applyIdentityRetired($current, $event),
            default => throw new InvalidArgumentException('Unknown event type: ' . $event::class),
        };
    }

    private function applyDisplayNameChanged(Identity $current, DisplayNameChanged $event): Identity
    {
        return new Identity(
            id: $current->id,
            role: $current->role,
            status: $current->status,
            displayName: $event->newValue,
            primaryEmail: $current->primaryEmail,
            emails: $current->emails,
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyPrimaryEmailChanged(Identity $current, PrimaryEmailChanged $event): Identity
    {
        return new Identity(
            id: $current->id,
            role: $current->role,
            status: $current->status,
            displayName: $current->displayName,
            primaryEmail: $event->newValue,
            emails: $current->emails,
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyEmailAdded(Identity $current, EmailAdded $event): Identity
    {
        $emails = $current->emails;
        if (!in_array($event->email, $emails, true)) {
            $emails[] = $event->email;
        }

        return new Identity(
            id: $current->id,
            role: $current->role,
            status: $current->status,
            displayName: $current->displayName,
            primaryEmail: $current->primaryEmail,
            emails: $emails,
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyEmailRemoved(Identity $current, EmailRemoved $event): Identity
    {
        $emails = array_values(array_filter(
            $current->emails,
            static fn(string $e): bool => $e !== $event->email,
        ));

        return new Identity(
            id: $current->id,
            role: $current->role,
            status: $current->status,
            displayName: $current->displayName,
            primaryEmail: $current->primaryEmail,
            emails: $emails,
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyRoleChanged(Identity $current, RoleChanged $event): Identity
    {
        return new Identity(
            id: $current->id,
            role: $event->newRole,
            status: $current->status,
            displayName: $current->displayName,
            primaryEmail: $current->primaryEmail,
            emails: $current->emails,
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyStatusChanged(Identity $current, StatusChanged $event): Identity
    {
        return new Identity(
            id: $current->id,
            role: $current->role,
            status: $event->newStatus,
            displayName: $current->displayName,
            primaryEmail: $current->primaryEmail,
            emails: $current->emails,
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyIdentityScrubbed(Identity $current, IdentityScrubbed $event): Identity
    {
        return new Identity(
            id: $current->id,
            role: $current->role,
            status: IdentityStatus::Scrubbed,
            displayName: null,
            primaryEmail: null,
            emails: [],
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyIdentitiesMerged(Identity $current, IdentitiesMerged $event): Identity
    {
        $emails = $current->emails;
        foreach ($event->absorbedEmails as $email) {
            if (!in_array($email, $emails, true)) {
                $emails[] = $email;
            }
        }

        return new Identity(
            id: $current->id,
            role: $current->role,
            status: $current->status,
            displayName: $current->displayName ?? $event->absorbedDisplayName,
            primaryEmail: $current->primaryEmail,
            emails: $emails,
            supersededBy: $current->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }

    private function applyIdentityRetired(Identity $current, IdentityRetired $event): Identity
    {
        return new Identity(
            id: $current->id,
            role: $current->role,
            status: IdentityStatus::Retired,
            displayName: $current->displayName,
            primaryEmail: $current->primaryEmail,
            emails: $current->emails,
            supersededBy: $event->supersededBy,
            createdAt: $current->createdAt,
            updatedAt: $event->occurredAt,
        );
    }
}
