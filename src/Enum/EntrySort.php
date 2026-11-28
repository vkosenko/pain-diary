<?php

declare(strict_types=1);

namespace App\Enum;

enum EntrySort: string
{
    case OccurredAt = 'occurred';
    case MaxIntensity = 'intensity';
}