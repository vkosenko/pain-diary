<?php

declare(strict_types=1);

namespace App\Enum;

enum BodyRegion: string
{
    case ArmLeft = 'arm_left';
    case ArmRight = 'arm_right';
    case LegLeft = 'leg_left';
    case LegRight = 'leg_right';

    public function label(): string
    {
        return match ($this) {
            self::ArmLeft => 'Left arm',
            self::ArmRight => 'Right arm',
            self::LegLeft => 'Left leg',
            self::LegRight => 'Right leg',
        };
    }
}