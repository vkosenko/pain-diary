<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Entry;
use App\Entity\Pain;
use App\Enum\BodyRegion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PainTest extends TestCase
{
    #[DataProvider('validIntensities')]
    public function testAcceptsIntensityWithinRange(int $intensity): void
    {
        $pain = new Pain(new Entry(new \DateTimeImmutable()), BodyRegion::UpperLegLeft, $intensity);

        self::assertSame($intensity, $pain->getIntensity());
    }

    /** @return iterable<string, array{int}> */
    public static function validIntensities(): iterable
    {
        yield 'minimum' => [Pain::MIN_INTENSITY];
        yield 'middle' => [5];
        yield 'maximum' => [Pain::MAX_INTENSITY];
    }

    #[DataProvider('invalidIntensities')]
    public function testRejectsIntensityOutsideRange(int $intensity): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Pain(new Entry(new \DateTimeImmutable()), BodyRegion::UpperLegLeft, $intensity);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidIntensities(): iterable
    {
        yield 'below minimum' => [Pain::MIN_INTENSITY - 1];
        yield 'above maximum' => [Pain::MAX_INTENSITY + 1];
    }
}