<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use App\Entity\Genre;
use App\Entity\Title;
use App\Entity\TitleCollection;
use App\Enum\TitleType;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;

#[Group('database')]
class TitleTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        foreach ($entityManager->getRepository(Title::class)->findAll() as $title) {
            $entityManager->remove($title);
        }
        foreach ($entityManager->getRepository(Genre::class)->findAll() as $genre) {
            $entityManager->remove($genre);
        }
        foreach ($entityManager->getRepository(TitleCollection::class)->findAll() as $collection) {
            $entityManager->remove($collection);
        }
        $entityManager->flush();
    }

    public function testGetCollectionReturnsSeededTitle(): void
    {
        $this->createTitle();

        static::createClient()->request('GET', '/api/titles');

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['totalItems' => 1]);
        self::assertJsonContains(['member' => [['name' => 'Back to the Future']]]);
    }

    public function testGetItemReturnsTitle(): void
    {
        $title = $this->createTitle();

        static::createClient()->request('GET', '/api/titles/'.$title->getId());

        self::assertResponseIsSuccessful();
        self::assertJsonContains([
            'name' => 'Back to the Future',
            'imdbId' => 'tt0088763',
            'genres' => [['name' => 'Sci-Fi']],
            'collection' => ['name' => 'Back to the Future Trilogy'],
        ]);
    }

    public function testPostIsNotAvailable(): void
    {
        static::createClient()->request('POST', '/api/titles', [
            'json' => ['name' => 'Back to the Future'],
        ]);

        self::assertResponseStatusCodeSame(405);
    }

    private function createTitle(): Title
    {
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Back to the Future')
            ->setSlug('back-to-the-future')
            ->setImdbId('tt0088763')
            ->setTmdbId('10523')
            ->setReleaseDate(new \DateTimeImmutable('1985-07-03'));

        $genre = new Genre()
            ->setName('Sci-Fi')
            ->setSlug('sci-fi');
        $title->addGenre($genre);

        $collection = new TitleCollection()
            ->setName('Back to the Future Trilogy')
            ->setSlug('back-to-the-future-trilogy');
        $title->setCollection($collection);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($genre);
        $entityManager->persist($collection);
        $entityManager->persist($title);
        $entityManager->flush();

        return $title;
    }
}
