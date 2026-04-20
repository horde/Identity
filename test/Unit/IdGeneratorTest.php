<?php

declare(strict_types=1);

namespace Horde\Identity\Test\Unit;

use Horde\Identity\IdGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdGenerator::class)]
final class IdGeneratorTest extends TestCase
{
    public function testFormatMatchesUuid(): void
    {
        $id = IdGenerator::generate();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $id,
        );
    }

    public function testVersionNibbleIsSeven(): void
    {
        $id = IdGenerator::generate();
        // Version nibble is the 13th hex character (first of the 3rd group)
        self::assertSame('7', $id[14]);
    }

    public function testVariantBitsAreCorrect(): void
    {
        $id = IdGenerator::generate();
        // Variant nibble is the 17th hex character (first of the 4th group)
        $variantNibble = hexdec($id[19]);
        // High 2 bits must be 10 → nibble is 8, 9, a, or b
        self::assertGreaterThanOrEqual(0x8, $variantNibble);
        self::assertLessThanOrEqual(0xB, $variantNibble);
    }

    public function testTwoCallsProduceDifferentIds(): void
    {
        $a = IdGenerator::generate();
        $b = IdGenerator::generate();

        self::assertNotSame($a, $b);
    }

    public function testIdsAreTimeOrdered(): void
    {
        $a = IdGenerator::generate();
        usleep(2000); // 2ms
        $b = IdGenerator::generate();

        // Lexicographic comparison works for UUID v7 due to timestamp prefix
        self::assertLessThan($b, $a);
    }
}
