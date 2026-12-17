<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Cache\CacheKeys;
use App\Entity\Genre;
use App\Entity\Title;
use App\Enum\TitleType;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Contracts\Cache\CacheInterface;

#[Group('database')]
class TitleControllerTest extends WebTestCase
{
    public function testHomeListsTitles(): void
    {
        $client = static::createClient();
        $this->clearDatabase();
        $title = $this->createTitle();

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertResponseHasHeader('cache-control');
        self::assertSelectorTextContains('h1', 'Movies');
        self::assertSelectorTextContains('.movie-card', 'Back to the Future');
        self::assertSelectorExists('a[href="/title/'.$title->getId().'"]');
    }

    public function testDetailPageShowsTitle(): void
    {
        $client = static::createClient();
        $this->clearDatabase();
        $title = $this->createTitle();

        $client->request('GET', '/title/'.$title->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Back to the Future');
        self::assertSelectorTextContains('h2', 'Overview');
        self::assertSelectorTextContains('body', 'tt0088763');
    }

    private function clearDatabase(): void
    {
        $entityManager = $this->entityManager();
        foreach ($entityManager->getRepository(Title::class)->findAll() as $title) {
            $entityManager->remove($title);
        }
        foreach ($entityManager->getRepository(Genre::class)->findAll() as $genre) {
            $entityManager->remove($genre);
        }
        $entityManager->flush();
        static::getContainer()->get(CacheInterface::class)->delete(CacheKeys::TITLES);
    }

    private function createTitle(): Title
    {
        $genre = new Genre()
            ->setName('Sci-Fi')
            ->setSlug('sci-fi');
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Back to the Future')
            ->setSlug('back-to-the-future')
            ->setOverview('A teenager travels back in time.')
            ->setReleaseDate(new \DateTimeImmutable('1985-07-03'))
            ->setRuntime(116)
            ->setImdbId('tt0088763');
        $title->addGenre($genre);

        $entityManager = $this->entityManager();
        $entityManager->persist($genre);
        $entityManager->persist($title);
        $entityManager->flush();

        return $title;
    }

    private function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
