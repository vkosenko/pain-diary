<?php

declare(strict_types=1);

namespace App\Form\Model;

use App\Entity\Entry;
use App\Enum\BodyRegion;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class PainEntryInput
{
    #[Assert\NotNull]
    #[Assert\LessThanOrEqual('now', message: 'The date cannot be in the future.')]
    public ?\DateTimeImmutable $occurredAt;

    /** @var list<PainInput> */
    #[Assert\Valid]
    public array $pains;

    public function __construct()
    {
        $this->occurredAt = new \DateTimeImmutable();
        $this->pains = array_map(
            static fn (BodyRegion $region): PainInput => new PainInput($region),
            BodyRegion::cases(),
        );
    }

    #[Assert\Callback]
    public function validateAtLeastOneRegion(ExecutionContextInterface $context): void
    {
        foreach ($this->pains as $pain) {
            if ($pain->selected) {
                return;
            }
        }

        $context->buildViolation('Please select at least one body region.')
            ->atPath('pains')
            ->addViolation();
    }

    public function toEntry(): Entry
    {
        if (null === $this->occurredAt) {
            throw new \LogicException('Cannot create an entry without a date. Validate the input first.');
        }

        $entry = new Entry($this->occurredAt);
        foreach ($this->pains as $pain) {
            if ($pain->selected && null !== $pain->intensity) {
                $entry->addPain($pain->region, $pain->intensity);
            }
        }

        return $entry;
    }
}