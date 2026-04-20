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

/**
 * Generates UUID v7 identifiers (RFC 9562).
 *
 * Time-ordered with 74 bits of randomness per millisecond.
 * Pure PHP, no external dependencies.
 */
final class IdGenerator
{
    public static function generate(): string
    {
        $time = (int) (microtime(true) * 1000);

        $bytes = random_bytes(16);

        // Timestamp: 48 bits in bytes 0-5
        $bytes[0] = chr(($time >> 40) & 0xFF);
        $bytes[1] = chr(($time >> 32) & 0xFF);
        $bytes[2] = chr(($time >> 24) & 0xFF);
        $bytes[3] = chr(($time >> 16) & 0xFF);
        $bytes[4] = chr(($time >> 8) & 0xFF);
        $bytes[5] = chr($time & 0xFF);

        // Version: set high nibble of byte 6 to 0111 (v7)
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x70);

        // Variant: set high 2 bits of byte 8 to 10
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
