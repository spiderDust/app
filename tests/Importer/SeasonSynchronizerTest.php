<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Entity\Episode;
use App\Entity\Season;
use App\Entity\Title;
use App\Enum\TitleType;
use App\Importer\Dto\EpisodeData;
use App\Importer\Dto\SeasonData;
use App\Importer\Dto\TitleData;
use App\Importer\Sync\SeasonSynchronizer;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
class SeasonSynchronizerTest extends KernelTestCase
{
    use CleansDatabase;

    public function testCreatesAndUpdatesSeasonsAndEpisodesWithoutDuplicates(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $title = new Title()
            ->setType(TitleType::Tv)
            ->setName('Twin Peaks')
            ->setSlug('twin-peaks')
            ->setTmdbId('1920');
        $em->persist($title);
        $em->flush();

        $synchronizer = self::getContainer()->get(SeasonSynchronizer::class);
        $synchronizer->sync($title, new TitleData(
            name: 'Twin Peaks',
            provider: 'tmdb',
            type: TitleType::Tv,
            seasons: [
                new SeasonData(
                    seasonNumber: 1,
                    name: 'Season 1',
                    episodes: [
                        new EpisodeData(episodeNumber: 1, name: 'Pilot', runtime: 90),
                    ],
                ),
            ],
        ));
        $em->flush();

        $synchronizer->sync($title, new TitleData(
            name: 'Twin Peaks',
            provider: 'tmdb',
            type: TitleType::Tv,
            seasons: [
                new SeasonData(
                    seasonNumber: 1,
                    name: 'First Season',
                    episodes: [
                        new EpisodeData(episodeNumber: 1, name: 'Northwest Passage', runtime: 94),
                        new EpisodeData(episodeNumber: 2, name: 'Traces to Nowhere', runtime: 47),
                    ],
                ),
            ],
        ));
        $em->flush();

        $seasons = $em->getRepository(Season::class)->findAll();
        self::assertCount(1, $seasons);
        self::assertSame('First Season', $seasons[0]->getName());

        $episodes = $em->getRepository(Episode::class)->findBy(['season' => $seasons[0]], ['episodeNumber' => 'ASC']);
        self::assertCount(2, $episodes);
        self::assertSame('Northwest Passage', $episodes[0]->getName());
        self::assertSame(94, $episodes[0]->getRuntime());
        self::assertSame('Traces to Nowhere', $episodes[1]->getName());
    }
}
