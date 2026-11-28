<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Entry;
use App\Entity\Pain;
use App\Enum\BodyRegion;
use App\Enum\EntrySort;
use App\Enum\SortDirection;
use App\Pagination\PaginatedResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Entry> */
class EntryRepository extends ServiceEntityRepository
{
    public const int PER_PAGE = 20;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Entry::class);
    }

    /**
     * @return PaginatedResult<Entry>
     */
    public function findPaginated(
        int $page,
        EntrySort $sort = EntrySort::OccurredAt,
        SortDirection $direction = SortDirection::Desc,
        ?BodyRegion $region = null,
    ): PaginatedResult {
        $page = max(1, $page);
        $total = $this->countFiltered($region);

        $qb = $this->createFilteredQueryBuilder($region)
            ->addSelect(sprintf(
                '(SELECT MAX(p_max.intensity) FROM %s p_max WHERE p_max.entry = e) AS HIDDEN maxIntensity',
                Pain::class,
            ))
            ->orderBy(match ($sort) {
                EntrySort::OccurredAt => 'e.occurredAt',
                EntrySort::MaxIntensity => 'maxIntensity',
            }, strtoupper($direction->value))
            ->addOrderBy('e.id', 'DESC') // stable order for equal values
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE);

        /** @var list<Entry> $entries */
        $entries = $qb->getQuery()->getResult();
        $this->preloadPains($entries);

        return new PaginatedResult($entries, $total, $page, self::PER_PAGE);
    }

    private function countFiltered(?BodyRegion $region): int
    {
        return (int) $this->createFilteredQueryBuilder($region)
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function createFilteredQueryBuilder(?BodyRegion $region): QueryBuilder
    {
        $qb = $this->createQueryBuilder('e');

        if (null !== $region) {
            $qb->andWhere(sprintf(
                'EXISTS (SELECT p_region.id FROM %s p_region WHERE p_region.entry = e AND p_region.region = :region)',
                Pain::class,
            ))->setParameter('region', $region->value);
        }

        return $qb;
    }

    /**
     * Loads the pains of all given entries in one query instead of one query per entry (N+1).
     *
     * @param list<Entry> $entries
     */
    private function preloadPains(array $entries): void
    {
        if ([] === $entries) {
            return;
        }

        $this->createQueryBuilder('e')
            ->select('e', 'p')
            ->leftJoin('e.pains', 'p')
            ->where('e IN (:entries)')
            ->setParameter('entries', $entries)
            ->getQuery()
            ->getResult();
    }
}