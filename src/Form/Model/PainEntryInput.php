<?php

declare(strict_types=1);

namespace App\Form\Model;

use App\Entity\Entry;
use App\Enum\BodyRegion;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Form model for creating and editing an entry. Keeps the entity free of setters.
 */
final class PainEntryInput
{
    #[Assert\NotNull]
    #[Assert\LessThanOrEqual('now', message: 'The start cannot be in the future.')]
    public ?\DateTimeImmutable $startedAt;

    #[Assert\LessThanOrEqual('now', message: 'The end cannot be in the future.')]
    #[Assert\GreaterThanOrEqual(propertyPath: 'startedAt', message: 'The end must not be before the start.')]
    public ?\DateTimeImmutable $endedAt = null;

    /** @var list<PainInput> */
    #[Assert\Valid]
    public array $pains;

    public function __construct()
    {
        $this->startedAt = new \DateTimeImmutable();
        $this->pains = array_map(
            static fn (BodyRegion $region): PainInput => new PainInput($region),
            BodyRegion::cases(),
        );
    }

    public static function fromEntry(Entry $entry): self
    {
        $input = new self();
        $input->startedAt = $entry->getStartedAt();
        $input->endedAt = $entry->getEndedAt();

        foreach ($entry->getPains() as $pain) {
            foreach ($input->pains as $row) {
                if ($row->region === $pain->getRegion()) {
                    $row->selected = true;
                    $row->intensity = $pain->getIntensity();
                }
            }
        }

        return $input;
    }

    #[Assert\Callback]
    public function validateAtLeastOneRegion(ExecutionContextInterface $context): void
    {
        if ([] === $this->selectedIntensities()) {
            $context->buildViolation('Please select at least one body region.')
                ->atPath('pains')
                ->addViolation();
        }
    }

    public function toEntry(): Entry
    {
        $entry = new Entry($this->requireStartedAt(), $this->endedAt);
        $entry->syncPains($this->selectedIntensities());

        return $entry;
    }

    public function applyTo(Entry $entry): void
    {
        $entry->reschedule($this->requireStartedAt(), $this->endedAt);
        $entry->syncPains($this->selectedIntensities());
    }

    /**
     * @return array<string, int> BodyRegion value => intensity
     */
    public function selectedIntensities(): array
    {
        $intensities = [];
        foreach ($this->pains as $pain) {
            if ($pain->selected && null !== $pain->intensity) {
                $intensities[$pain->region->value] = $pain->intensity;
            }
        }

        return $intensities;
    }

    private function requireStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt ?? throw new \LogicException('The input has no start. Validate it first.');
    }
}