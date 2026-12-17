<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Genre;
use App\Entity\Title;
use App\Entity\TitleCollection;
use App\Enum\TitleType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class TitleFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $adventure = $this->createGenre('Adventure', 'adventure');
        $sciFi = $this->createGenre('Sci-Fi', 'sci-fi');
        $horror = $this->createGenre('Horror', 'horror');
        $drama = $this->createGenre('Drama', 'drama');

        foreach ([$adventure, $sciFi, $horror, $drama] as $genre) {
            $manager->persist($genre);
        }

        $futureCollection = $this->createCollection('Back to the Future Trilogy', 'back-to-the-future-trilogy');
        $bladeRunnerCollection = $this->createCollection('Blade Runner', 'blade-runner-collection');
        $manager->persist($futureCollection);
        $manager->persist($bladeRunnerCollection);

        $manager->persist($this->createTitle(
            'Back to the Future',
            'back-to-the-future',
            '1985-07-03',
            'tt0088763',
            '10523',
            116,
            [$adventure, $sciFi],
            $futureCollection,
        ));
        $manager->persist($this->createTitle(
            'Blade Runner',
            'blade-runner',
            '1982-06-25',
            'tt0083658',
            '335',
            117,
            [$sciFi, $drama],
            $bladeRunnerCollection,
        ));
        $manager->persist($this->createTitle(
            'The Thing',
            'the-thing',
            '1982-06-25',
            'tt0084787',
            '4153',
            109,
            [$horror, $sciFi],
        ));

        $manager->flush();
    }

    private function createGenre(string $name, string $slug): Genre
    {
        return new Genre()
            ->setName($name)
            ->setSlug($slug);
    }

    private function createCollection(string $name, string $slug): TitleCollection
    {
        return new TitleCollection()
            ->setName($name)
            ->setSlug($slug);
    }

    /** @param list<Genre> $genres */
    private function createTitle(
        string $name,
        string $slug,
        string $releaseDate,
        string $imdbId,
        string $tmdbId,
        int $runtime,
        array $genres,
        ?TitleCollection $collection = null,
    ): Title {
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName($name)
            ->setSlug($slug)
            ->setOriginalName($name)
            ->setReleaseDate(new \DateTimeImmutable($releaseDate))
            ->setRuntime($runtime)
            ->setImdbId($imdbId)
            ->setTmdbId($tmdbId)
            ->setExternalIds(['rt' => $tmdbId, 'letterboxd' => $slug])
            ->setCollection($collection);

        foreach ($genres as $genre) {
            $title->addGenre($genre);
        }

        return $title;
    }
}
