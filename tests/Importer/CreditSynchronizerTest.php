<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Entity\Credit;
use App\Entity\Person;
use App\Entity\Title;
use App\Enum\CreditCategory;
use App\Enum\CreditJob;
use App\Enum\TitleType;
use App\Importer\Dto\CreditData;
use App\Importer\Dto\TitleData;
use App\Importer\Sync\CreditSynchronizer;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
class CreditSynchronizerTest extends KernelTestCase
{
    use CleansDatabase;

    public function testCreatesAndUpdatesCreditsWithoutDuplicatingPeople(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $title = $this->createTitle($em);
        $synchronizer = self::getContainer()->get(CreditSynchronizer::class);

        $synchronizer->sync($title, new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            credits: [
                new CreditData(
                    personName: 'Sigourney Weaver',
                    category: CreditCategory::Cast,
                    characterName: 'Ripley',
                    billingOrder: 0,
                    personTmdbId: '10205',
                    profilePath: 'https://image.tmdb.org/t/p/w185/weaver.jpg',
                ),
                new CreditData(
                    personName: 'James Cameron',
                    category: CreditCategory::Crew,
                    job: CreditJob::Director,
                    personTmdbId: '2710',
                ),
            ],
        ));
        $em->flush();

        $synchronizer->sync($title, new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            credits: [
                new CreditData(
                    personName: 'Sigourney Weaver',
                    category: CreditCategory::Cast,
                    characterName: 'Ellen Ripley',
                    billingOrder: 1,
                    personTmdbId: '10205',
                ),
            ],
        ));
        $em->flush();

        self::assertCount(2, $em->getRepository(Person::class)->findAll());
        $credits = $em->getRepository(Credit::class)->findAll();
        self::assertCount(2, $credits);

        $cast = $em->getRepository(Credit::class)->findOneBy(['category' => CreditCategory::Cast]);
        self::assertNotNull($cast);
        self::assertSame('Ellen Ripley', $cast->getCharacterName());
        self::assertSame(1, $cast->getBillingOrder());
    }

    public function testReusesExistingPersonMatchedByName(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $title = $this->createTitle($em);
        $person = new Person()->setName('James Cameron');
        $em->persist($person);
        $em->flush();

        $synchronizer = self::getContainer()->get(CreditSynchronizer::class);
        $synchronizer->sync($title, new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            credits: [
                new CreditData(
                    personName: 'James Cameron',
                    category: CreditCategory::Crew,
                    job: CreditJob::Director,
                    personTmdbId: '2710',
                    profilePath: 'https://image.tmdb.org/t/p/w185/cameron.jpg',
                ),
            ],
        ));
        $em->flush();

        self::assertCount(1, $em->getRepository(Person::class)->findAll());
        $credit = $em->getRepository(Credit::class)->findOneBy(['title' => $title]);
        self::assertNotNull($credit);
        self::assertSame($person->getId(), $credit->getPerson()?->getId());
        self::assertSame('2710', $person->getTmdbId());
        self::assertSame('https://image.tmdb.org/t/p/w185/cameron.jpg', $person->getProfilePath());
    }

    private function createTitle(EntityManagerInterface $em): Title
    {
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setImdbId('tt0090605');
        $em->persist($title);
        $em->flush();

        return $title;
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
