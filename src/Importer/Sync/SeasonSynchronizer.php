<?php

declare(strict_types=1);

namespace App\Importer\Sync;

use App\Entity\Episode;
use App\Entity\Season;
use App\Entity\Title;
use App\Importer\Dto\TitleData;
use Doctrine\ORM\EntityManagerInterface;

final readonly class SeasonSynchronizer
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function sync(Title $title, TitleData $data): void
    {
        $seasonRepository = $this->entityManager->getRepository(Season::class);
        $episodeRepository = $this->entityManager->getRepository(Episode::class);

        foreach ($data->seasons as $seasonData) {
            $season = $seasonRepository->findOneBy([
                'title' => $title,
                'seasonNumber' => $seasonData->seasonNumber,
            ]);

            if (null === $season) {
                $season = new Season()
                    ->setTitle($title)
                    ->setSeasonNumber($seasonData->seasonNumber);
                $this->entityManager->persist($season);
            }

            $season
                ->setName($seasonData->name)
                ->setOverview($seasonData->overview)
                ->setAirDate($seasonData->airDate)
                ->setPosterPath($seasonData->posterPath);

            foreach ($seasonData->episodes as $episodeData) {
                $episode = $episodeRepository->findOneBy([
                    'season' => $season,
                    'episodeNumber' => $episodeData->episodeNumber,
                ]);

                if (null === $episode) {
                    $episode = new Episode()
                        ->setSeason($season)
                        ->setEpisodeNumber($episodeData->episodeNumber);
                    $this->entityManager->persist($episode);
                }

                $episode
                    ->setName($episodeData->name)
                    ->setOverview($episodeData->overview)
                    ->setAirDate($episodeData->airDate)
                    ->setRuntime($episodeData->runtime)
                    ->setStillPath($episodeData->stillPath);
            }
        }
    }
}
