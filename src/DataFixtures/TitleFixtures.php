<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Title;
use App\Enum\TitleType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class TitleFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $manager->persist($this->createTitle(
            'Back to the Future',
            'back-to-the-future',
            '1985-07-03',
            'tt0088763',
            '10523',
            116,
        ));
        $manager->persist($this->createTitle(
            'Blade Runner',
            'blade-runner',
            '1982-06-25',
            'tt0083658',
            '335',
            117,
        ));
        $manager->persist($this->createTitle(
            'The Thing',
            'the-thing',
            '1982-06-25',
            'tt0084787',
            '4153',
            109,
        ));

        $manager->flush();
    }

    /**
     * @throws \DateMalformedStringException
     */
    private function createTitle(
        string $name,
        string $slug,
        string $releaseDate,
        string $imdbId,
        string $tmdbId,
        int $runtime,
    ): Title {
        return new Title()
            ->setType(TitleType::Movie)
            ->setName($name)
            ->setSlug($slug)
            ->setOriginalName($name)
            ->setReleaseDate(new \DateTimeImmutable($releaseDate))
            ->setRuntime($runtime)
            ->setImdbId($imdbId)
            ->setTmdbId($tmdbId)
            ->setExternalIds(['rt' => $tmdbId, 'letterboxd' => $slug]);
    }
}
