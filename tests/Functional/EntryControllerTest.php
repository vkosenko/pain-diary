<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Entry;
use App\Enum\BodyRegion;
use App\Repository\EntryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EntryControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        // Log in the real "demo" user from the configured provider. A hand-built user
        // would differ in its password hash, and Symfony would log it out on the next request.
        $userProvider = self::getContainer()->get('security.user.provider.concrete.app_users');
        $this->client->loginUser($userProvider->loadUserByIdentifier('demo'));
    }

    public function testCreatesEntryWithSelectedRegions(): void
    {
        $this->client->request('GET', '/entries/new');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Save entry', [
            'pain_entry[pains][0][selected]' => true,   // left upper arm
            'pain_entry[pains][0][intensity]' => '7',
            'pain_entry[pains][7][selected]' => true,   // right lower leg
            'pain_entry[pains][7][intensity]' => '3',
        ]);

        self::assertResponseRedirects('/entries');

        $entries = $this->repository()->findAll();
        self::assertCount(1, $entries);

        $painsByRegion = [];
        foreach ($entries[0]->getPains() as $pain) {
            $painsByRegion[$pain->getRegion()->value] = $pain->getIntensity();
        }
        self::assertEqualsCanonicalizing(['upper_arm_left' => 7, 'lower_leg_right' => 3], $painsByRegion);
    }

    public function testRejectsEntryWithoutSelectedRegion(): void
    {
        $this->client->request('GET', '/entries/new');

        $this->client->submitForm('Save entry');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Please select at least one body region.');
        self::assertCount(0, $this->repository()->findAll());
    }

    public function testListShowsEntries(): void
    {
        $this->createEntry(BodyRegion::UpperArmLeft, 5);
        $this->createEntry(BodyRegion::LowerLegRight, 8);

        $this->client->request('GET', '/entries');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, 'tbody tr');
    }

    public function testDeletesEntry(): void
    {
        $entry = $this->createEntry(BodyRegion::UpperLegLeft, 4);
        $id = $entry->getId();

        $crawler = $this->client->request('GET', '/entries');
        $form = $crawler->filter(sprintf('form[action^="/entries/%d/delete"]', $id))->form();
        $this->client->submit($form);

        self::assertResponseRedirects();
        self::assertNull($this->repository()->find($id));
    }

    public function testRejectsEndBeforeStart(): void
    {
        $this->client->request('GET', '/entries/new');

        $this->client->submitForm('Save entry', [
            'pain_entry[startedAt]' => '2026-11-20T10:00',
            'pain_entry[endedAt]' => '2026-11-20T09:00',
            'pain_entry[pains][0][selected]' => true,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The end must not be before the start.');
    }

    private function createEntry(BodyRegion $region, int $intensity): Entry
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $entry = new Entry(new \DateTimeImmutable('-1 hour'));
        $entry->addPain($region, $intensity);
        $entityManager->persist($entry);
        $entityManager->flush();

        return $entry;
    }

    private function repository(): EntryRepository
    {
        return self::getContainer()->get(EntryRepository::class);
    }
}