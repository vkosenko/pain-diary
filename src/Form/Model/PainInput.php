<?php

declare(strict_types=1);

namespace App\Form\Model;

use App\Entity\Pain;
use App\Enum\BodyRegion;
use Symfony\Component\Validator\Constraints as Assert;

final class PainInput
{
    public bool $selected = false;

    #[Assert\NotNull]
    #[Assert\Range(min: Pain::MIN_INTENSITY, max: Pain::MAX_INTENSITY)]
    public ?int $intensity = 5;

    public function __construct(
        public readonly BodyRegion $region,
    ) {
    }
}