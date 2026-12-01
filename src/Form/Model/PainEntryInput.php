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
        if (null === $this->startedAt) {
            throw new \LogicException('Cannot create an entry without a start. Validate the input first.');
        }

        $entry = new Entry($this->startedAt, $this->endedAt);
        foreach ($this->pains as $pain) {
            if ($pain->selected && null !== $pain->intensity) {
                $entry->addPain($pain->region, $pain->intensity);
            }
        }

        return $entry;
    }
}