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

namespace Horde\Identity\Exception;

use RuntimeException;
use Throwable;

class IdentityNotFoundException extends RuntimeException
{
    public function __construct(string $id, ?Throwable $previous = null)
    {
        parent::__construct(
            sprintf('Identity not found: %s', $id),
            0,
            $previous,
        );
    }
}
