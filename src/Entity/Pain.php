<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BodyRegion;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'pain')]
#[ORM\UniqueConstraint(name: 'uniq_pain_entry_region', columns: ['entry_id', 'region'])]
#[ORM\Index(name: 'idx_pain_region', columns: ['region'])]
class Pain
{
    public const int MIN_INTENSITY = 0;
    public const int MAX_INTENSITY = 10;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'pains')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Entry $entry;

    #[ORM\Column(length: 20, enumType: BodyRegion::class)]
    private BodyRegion $region;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $intensity;

    public function __construct(Entry $entry, BodyRegion $region, int $intensity)
    {
        self::assertValidIntensity($intensity);

        $this->entry = $entry;
        $this->region = $region;
        $this->intensity = $intensity;
    }

    public function changeIntensity(int $intensity): void
    {
        self::assertValidIntensity($intensity);

        $this->intensity = $intensity;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntry(): Entry
    {
        return $this->entry;
    }

    public function getRegion(): BodyRegion
    {
        return $this->region;
    }

    public function getIntensity(): int
    {
        return $this->intensity;
    }

    private static function assertValidIntensity(int $intensity): void
    {
        if ($intensity < self::MIN_INTENSITY || $intensity > self::MAX_INTENSITY) {
            throw new \InvalidArgumentException(sprintf(
                'Intensity must be between %d and %d, %d given.',
                self::MIN_INTENSITY,
                self::MAX_INTENSITY,
                $intensity,
            ));
        }
    }
}