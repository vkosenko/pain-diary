<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Entry;
use App\Enum\BodyRegion;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Generates realistic-looking demo data (no real patient data).
 */
final class AppFixtures extends Fixture
{
    private const int ENTRY_COUNT = 60;

    public function load(ObjectManager $manager): void
    {
        mt_srand(42); // reproducible data

        $regions = BodyRegion::cases();
        $now = new \DateTimeImmutable();

        for ($i = 0; $i < self::ENTRY_COUNT; ++$i) {
            $hoursAgo = $i * 13 + mt_rand(0, 6);
            $entry = new Entry($now->modify(sprintf('-%d hours', $hoursAgo)));

            shuffle($regions);
            foreach (array_slice($regions, 0, mt_rand(1, 3)) as $region) {
                $entry->addPain($region, mt_rand(1, 10));
            }

            $manager->persist($entry);
        }

        $manager->flush();
    }
}