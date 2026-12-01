<?php

declare(strict_types=1);

namespace App\Tests\Unit\Form\Model;

use App\Enum\BodyRegion;
use App\Form\Model\PainEntryInput;
use App\Form\Model\PainInput;
use PHPUnit\Framework\TestCase;

final class PainEntryInputTest extends TestCase
{
    public function testProvidesOneRowPerBodyRegion(): void
    {
        $input = new PainEntryInput();

        self::assertSame(
            BodyRegion::cases(),
            array_map(static fn (PainInput $pain): BodyRegion => $pain->region, $input->pains),
        );
    }

    public function testToEntryContainsOnlySelectedRegions(): void
    {
        $input = new PainEntryInput();
        $input->occurredAt = new \DateTimeImmutable('2026-11-20 08:30');
        $input->pains[0]->selected = true; // left upper arm
        $input->pains[0]->intensity = 4;
        $input->pains[7]->selected = true; // right lower leg
        $input->pains[7]->intensity = 8;

        $entry = $input->toEntry();

        $painsByRegion = [];
        foreach ($entry->getPains() as $pain) {
            $painsByRegion[$pain->getRegion()->value] = $pain->getIntensity();
        }

        self::assertSame(['upper_arm_left' => 4, 'lower_leg_right' => 8], $painsByRegion);
        self::assertEquals($input->occurredAt, $entry->getOccurredAt());
    }
}