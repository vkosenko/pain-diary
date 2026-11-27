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
#[ORM\Index(name: 'idx_entry_occurred_at', columns: ['occurred_at'])]
class Entry
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $occurredAt;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Pain> */
    #[ORM\OneToMany(targetEntity: Pain::class, mappedBy: 'entry', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['region' => 'ASC'])]
    private Collection $pains;

    public function __construct(\DateTimeImmutable $occurredAt)
    {
        $this->occurredAt = $occurredAt;
        $this->createdAt = new \DateTimeImmutable();
        $this->pains = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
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