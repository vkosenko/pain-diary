<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Entry;
use App\Entity\Pain;
use App\Enum\BodyRegion;
use PHPUnit\Framework\TestCase;

final class EntryTest extends TestCase
{
    public function testAddPainCreatesPainForRegion(): void
    {
        $entry = new Entry(new \DateTimeImmutable('2026-11-27 12:00'));

        $pain = $entry->addPain(BodyRegion::UpperArmLeft, 7);

        self::assertSame($entry, $pain->getEntry());
        self::assertSame(BodyRegion::UpperArmLeft, $pain->getRegion());
        self::assertSame(7, $pain->getIntensity());
        self::assertCount(1, $entry->getPains());
        self::assertTrue($entry->hasRegion(BodyRegion::UpperArmLeft));
        self::assertFalse($entry->hasRegion(BodyRegion::UpperArmRight));
    }

    public function testSameRegionCannotBeAddedTwice(): void
    {
        $entry = new Entry(new \DateTimeImmutable());
        $entry->addPain(BodyRegion::LowerLegRight, 3);

        $this->expectException(\DomainException::class);

        $entry->addPain(BodyRegion::LowerLegRight, 5);
    }

    public function testMaxIntensityIsZeroWithoutPains(): void
    {
        self::assertSame(0, (new Entry(new \DateTimeImmutable()))->getMaxIntensity());
    }

    public function testMaxIntensityReturnsHighestValue(): void
    {
        $entry = new Entry(new \DateTimeImmutable());
        $entry->addPain(BodyRegion::UpperArmLeft, 4);
        $entry->addPain(BodyRegion::LowerLegLeft, 9);
        $entry->addPain(BodyRegion::LowerArmRight, 2);

        self::assertSame(9, $entry->getMaxIntensity());
    }

    public function testPainsAreReturnedInBodyOrder(): void
    {
        $entry = new Entry(new \DateTimeImmutable());
        $entry->addPain(BodyRegion::LowerLegRight, 1);
        $entry->addPain(BodyRegion::UpperArmLeft, 1);
        $entry->addPain(BodyRegion::LowerArmRight, 1);

        $regions = array_map(
            static fn (Pain $pain): BodyRegion => $pain->getRegion(),
            $entry->getPainsInBodyOrder(),
        );

        self::assertSame(
            [BodyRegion::UpperArmLeft, BodyRegion::LowerArmRight, BodyRegion::LowerLegRight],
            $regions,
        );
    }

    public function testEndMustNotBeBeforeStart(): void
    {
        $this->expectException(\DomainException::class);

        new Entry(new \DateTimeImmutable('2026-11-27 12:00'), new \DateTimeImmutable('2026-11-27 11:59'));
    }

    public function testDurationInMinutes(): void
    {
        $entry = new Entry(new \DateTimeImmutable('2026-11-27 12:00'), new \DateTimeImmutable('2026-11-27 13:45'));

        self::assertSame(105, $entry->getDurationInMinutes());
    }

    public function testDurationIsNullWithoutEnd(): void
    {
        self::assertNull((new Entry(new \DateTimeImmutable()))->getDurationInMinutes());
    }

    public function testSyncPainsUpdatesRemovesAndAdds(): void
    {
        $entry = new Entry(new \DateTimeImmutable());
        $kept = $entry->addPain(BodyRegion::UpperArmLeft, 3);
        $entry->addPain(BodyRegion::LowerLegRight, 6);

        $entry->syncPains(['upper_arm_left' => 9, 'upper_leg_left' => 2]);

        $intensities = [];
        foreach ($entry->getPains() as $pain) {
            $intensities[$pain->getRegion()->value] = $pain->getIntensity();
        }

        self::assertEqualsCanonicalizing(['upper_arm_left' => 9, 'upper_leg_left' => 2], $intensities);
        self::assertSame(9, $kept->getIntensity(), 'Existing pain must be updated in place, not replaced');
    }

    public function testSyncPainsRequiresAtLeastOneRegion(): void
    {
        $entry = new Entry(new \DateTimeImmutable());
        $entry->addPain(BodyRegion::UpperArmLeft, 3);

        $this->expectException(\DomainException::class);

        $entry->syncPains([]);
    }

    public function testRescheduleRejectsEndBeforeStart(): void
    {
        $entry = new Entry(new \DateTimeImmutable('2026-11-27 12:00'));

        $this->expectException(\DomainException::class);

        $entry->reschedule(new \DateTimeImmutable('2026-11-27 12:00'), new \DateTimeImmutable('2026-11-27 11:00'));
    }
}