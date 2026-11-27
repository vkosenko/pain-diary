<?php

declare(strict_types=1);

namespace App\Enum;

enum BodyRegion: string
{
    case UpperArmLeft = 'upper_arm_left';
    case UpperArmRight = 'upper_arm_right';
    case LowerArmLeft = 'lower_arm_left';
    case LowerArmRight = 'lower_arm_right';
    case UpperLegLeft = 'upper_leg_left';
    case UpperLegRight = 'upper_leg_right';
    case LowerLegLeft = 'lower_leg_left';
    case LowerLegRight = 'lower_leg_right';

    public function label(): string
    {
        return match ($this) {
            self::UpperArmLeft => 'Left upper arm',
            self::UpperArmRight => 'Right upper arm',
            self::LowerArmLeft => 'Left forearm',
            self::LowerArmRight => 'Right forearm',
            self::UpperLegLeft => 'Left thigh',
            self::UpperLegRight => 'Right thigh',
            self::LowerLegLeft => 'Left lower leg',
            self::LowerLegRight => 'Right lower leg',
        };
    }
}