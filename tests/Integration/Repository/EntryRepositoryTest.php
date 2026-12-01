<?php

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Entity\Entry;
use App\Enum\BodyRegion;
use App\Enum\EntrySort;
use App\Enum\SortDirection;
use App\Repository\EntryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Runs against the real test database. Each test is rolled back by DAMA\DoctrineTestBundle.
 */
final class EntryRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private EntryRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $repository = $container->get(EntryRepository::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        self::assertInstanceOf(EntryRepository::class, $repository);

        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    public function testPaginatesResults(): void
    {
        for ($i = 0; $i < EntryRepository::PER_PAGE + 5; ++$i) {
            $this->createEntry(sprintf('-%d hours', $i), [BodyRegion::UpperArmLeft->value => 5]);
        }

        $firstPage = $this->repository->findPaginated(1);
        $secondPage = $this->repository->findPaginated(2);

        self::assertSame(EntryRepository::PER_PAGE + 5, $firstPage->total);
        self::assertSame(2, $firstPage->pageCount());
        self::assertCount(EntryRepository::PER_PAGE, $firstPage->items);
        self::assertCount(5, $secondPage->items);
        self::assertFalse($secondPage->hasNext());
    }

    public function testSortsByMaxIntensity(): void
    {
        $this->createEntry('-1 hour', [BodyRegion::UpperArmLeft->value => 3]);
        $this->createEntry('-2 hours', [BodyRegion::UpperArmLeft->value => 2, BodyRegion::LowerLegLeft->value => 9]);
        $this->createEntry('-3 hours', [BodyRegion::LowerArmRight->value => 6]);

        $result = $this->repository->findPaginated(1, EntrySort::MaxIntensity, SortDirection::Desc);

        self::assertSame([9, 6, 3], array_map(static fn (Entry $e): int => $e->getMaxIntensity(), $result->items));
    }

    public function testFiltersByAnyOfTheGivenRegions(): void
    {
        $leftArm = $this->createEntry('-1 hour', [BodyRegion::UpperArmLeft->value => 4]);
        $this->createEntry('-2 hours', [BodyRegion::LowerLegRight->value => 4]);
        $rightArm = $this->createEntry('-3 hours', [BodyRegion::UpperArmRight->value => 4]);

        $result = $this->repository->findPaginated(1, regions: [BodyRegion::UpperArmLeft, BodyRegion::UpperArmRight]);

        self::assertSame(2, $result->total);
        self::assertSame(
            [$leftArm->getId(), $rightArm->getId()],
            array_map(static fn (Entry $e): ?int => $e->getId(), $result->items),
        );
    }

    /**
     * @param array<string, int> $pains region value => intensity
     */
    private function createEntry(string $occurredAt, array $pains): Entry
    {
        $entry = new Entry(new \DateTimeImmutable($occurredAt));
        foreach ($pains as $region => $intensity) {
            $entry->addPain(BodyRegion::from($region), $intensity);
        }

        $this->entityManager->persist($entry);
        $this->entityManager->flush();

        return $entry;
    }
}