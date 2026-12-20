<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Entity\Genre;
use App\Entity\Title;
use App\Enum\TitleType;
use App\Importer\Dto\TitleData;
use App\Importer\Sync\TitleUpserter;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
class TitleUpserterTest extends KernelTestCase
{
    use CleansDatabase;

    public function testUpsertCreatesTitleAndDeduplicatesGenres(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $upserter = self::getContainer()->get(TitleUpserter::class);

        $title = $upserter->upsert(new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            imdbId: 'tt0090605',
            tmdbId: '679',
            overview: 'Ripley returns to LV-426.',
            releaseDate: new \DateTimeImmutable('1986-07-18'),
            runtime: 137,
            genres: ['Action', 'Sci-Fi'],
        ));
        $em->flush();

        $updated = $upserter->upsert(new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            imdbId: 'tt0090605',
            tmdbId: '679',
            overview: 'Updated overview.',
            genres: ['Action', 'Sci-Fi', 'Thriller'],
        ));
        $em->flush();

        self::assertSame($title->getId(), $updated->getId());
        self::assertSame(TitleType::Movie, $updated->getType());
        self::assertSame('aliens', $updated->getSlug());
        self::assertSame('Updated overview.', $updated->getOverview());
        self::assertCount(1, $em->getRepository(Title::class)->findAll());
        self::assertCount(3, $em->getRepository(Genre::class)->findAll());
    }

    public function testUpsertMatchesExistingTitleByTmdbIdOrSlug(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $upserter = self::getContainer()->get(TitleUpserter::class);

        $existing = new Title()
            ->setType(TitleType::Movie)
            ->setName('Blade Runner')
            ->setSlug('blade-runner')
            ->setTmdbId('78');
        $em->persist($existing);
        $em->flush();

        $byTmdb = $upserter->upsert(new TitleData(
            name: 'Blade Runner: The Final Cut',
            provider: 'tmdb',
            tmdbId: '78',
        ));
        $em->flush();

        self::assertSame($existing->getId(), $byTmdb->getId());

        $bySlug = $upserter->upsert(new TitleData(
            name: 'Blade Runner',
            provider: 'omdb',
            imdbId: 'tt0083658',
        ));
        $em->flush();

        self::assertSame($existing->getId(), $bySlug->getId());
        self::assertSame('tt0083658', $bySlug->getImdbId());
        self::assertCount(1, $em->getRepository(Title::class)->findAll());
    }

    public function testNonEnglishLocaleDoesNotOverwriteExistingEnglishFields(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $upserter = self::getContainer()->get(TitleUpserter::class);

        $upserter->upsert(new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            tmdbId: '679',
            overview: 'Ripley returns to LV-426.',
            locale: 'en',
        ));
        $em->flush();

        $title = $upserter->upsert(new TitleData(
            name: 'Aliens, le retour',
            provider: 'tmdb',
            tmdbId: '679',
            overview: 'Ripley retourne sur LV-426.',
            locale: 'fr',
        ));
        $em->flush();

        self::assertSame('Aliens', $title->getName());
        self::assertSame('Ripley returns to LV-426.', $title->getOverview());
    }

    public function testNonEnglishLocaleSetsFieldsOnNewTitle(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $upserter = self::getContainer()->get(TitleUpserter::class);

        $title = $upserter->upsert(new TitleData(
            name: 'Aliens, le retour',
            provider: 'tmdb',
            tmdbId: '679',
            overview: 'Ripley retourne sur LV-426.',
            locale: 'fr',
        ));
        $em->flush();

        self::assertSame('Aliens, le retour', $title->getName());
        self::assertSame('Ripley retourne sur LV-426.', $title->getOverview());
    }

    public function testUpsertPersistsTvTypeAndAirDates(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $upserter = self::getContainer()->get(TitleUpserter::class);

        $title = $upserter->upsert(new TitleData(
            name: 'Twin Peaks',
            provider: 'tmdb',
            tmdbId: '1920',
            type: TitleType::Tv,
            firstAirDate: new \DateTimeImmutable('1990-04-08'),
            lastAirDate: new \DateTimeImmutable('1991-06-10'),
        ));
        $em->flush();

        self::assertSame(TitleType::Tv, $title->getType());
        self::assertSame('1990-04-08', $title->getFirstAirDate()?->format('Y-m-d'));
        self::assertSame('1991-06-10', $title->getLastAirDate()?->format('Y-m-d'));
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
