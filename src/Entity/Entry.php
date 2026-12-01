<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BodyRegion;
use App\Repository\EntryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EntryRepository::class)]
#[ORM\Table(name: 'entry')]
#[ORM\Index(name: 'idx_entry_started_at', columns: ['started_at'])]
class Entry
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $startedAt;

    /** Null means: still ongoing or unknown. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $endedAt;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Pain> */
    #[ORM\OneToMany(targetEntity: Pain::class, mappedBy: 'entry', cascade: ['persist'], orphanRemoval: true)]
    private Collection $pains;

        public function __construct(\DateTimeImmutable $startedAt, ?\DateTimeImmutable $endedAt = null)
    {
        self::assertValidPeriod($startedAt, $endedAt);

        $this->startedAt = $startedAt;
        $this->endedAt = $endedAt;
        $this->createdAt = new \DateTimeImmutable();
        $this->pains = new ArrayCollection();
    }

    public function reschedule(\DateTimeImmutable $startedAt, ?\DateTimeImmutable $endedAt): void
    {
        self::assertValidPeriod($startedAt, $endedAt);

        $this->startedAt = $startedAt;
        $this->endedAt = $endedAt;
    }

    /**
     * Brings the pains in line with the given intensities: existing pains are updated in place,
     * missing regions are removed, new ones are added.
     *
     * Updating instead of "remove all, add again" matters: Doctrine flushes INSERTs before
     * DELETEs, so re-adding a region would violate the unique index (entry_id, region).
     *
     * @param array<string, int> $intensities BodyRegion value => intensity
     */
    public function syncPains(array $intensities): void
    {
        if ([] === $intensities) {
            throw new \DomainException('An entry needs at least one body region.');
        }

        foreach ($this->pains->toArray() as $pain) {
            $region = $pain->getRegion()->value;

            if (!\array_key_exists($region, $intensities)) {
                $this->pains->removeElement($pain);
                continue;
            }

            $pain->changeIntensity($intensities[$region]);
            unset($intensities[$region]);
        }

        foreach ($intensities as $region => $intensity) {
            $this->addPain(BodyRegion::from($region), $intensity);
        }
    }

    private static function assertValidPeriod(\DateTimeImmutable $startedAt, ?\DateTimeImmutable $endedAt): void
    {
        if (null !== $endedAt && $endedAt < $startedAt) {
            throw new \DomainException('The end of an entry must not be before its start.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getEndedAt(): ?\DateTimeImmutable
    {
        return $this->endedAt;
    }

    public function getDurationInMinutes(): ?int
    {
        if (null === $this->endedAt) {
            return null;
        }

        return intdiv($this->endedAt->getTimestamp() - $this->startedAt->getTimestamp(), 60);
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, Pain> */
    public function getPains(): Collection
    {
        return $this->pains;
    }

    /**
     * Pains sorted like the BodyRegion cases (arms first, then legs; left before right).
     *
     * @return list<Pain>
     */
    public function getPainsInBodyOrder(): array
    {
        $order = array_flip(array_map(
            static fn (BodyRegion $region): string => $region->value,
            BodyRegion::cases(),
        ));

        $pains = $this->pains->toArray();
        usort(
            $pains,
            static fn (Pain $a, Pain $b): int => $order[$a->getRegion()->value] <=> $order[$b->getRegion()->value],
        );

        return $pains;
    }

    public function addPain(BodyRegion $region, int $intensity): Pain
    {
        if ($this->hasRegion($region)) {
            throw new \DomainException(sprintf('Region "%s" is already part of this entry.', $region->value));
        }

        $pain = new Pain($this, $region, $intensity);
        $this->pains->add($pain);

        return $pain;
    }

    public function hasRegion(BodyRegion $region): bool
    {
        return $this->pains->exists(
            static fn (int $key, Pain $pain): bool => $pain->getRegion() === $region,
        );
    }

    public function getMaxIntensity(): int
    {
        $max = 0;
        foreach ($this->pains as $pain) {
            $max = max($max, $pain->getIntensity());
        }

        return $max;
    }
}