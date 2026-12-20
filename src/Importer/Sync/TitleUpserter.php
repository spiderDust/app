<?php

declare(strict_types=1);

namespace App\Importer\Sync;

use App\Entity\Genre;
use App\Entity\Title;
use App\Importer\Dto\TitleData;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

final readonly class TitleUpserter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SluggerInterface $slugger,
    ) {
    }

    public function upsert(TitleData $data): Title
    {
        $title = $this->findExisting($data) ?? new Title();
        $slug = $this->slugger->slug((string) ($title->getName() ?? $data->name))->lower()->toString();

        $title
            ->setType($data->type)
            ->setSlug($slug)
            ->setOriginalName($data->originalName ?? $data->name)
            ->setReleaseDate($data->releaseDate)
            ->setFirstAirDate($data->firstAirDate)
            ->setLastAirDate($data->lastAirDate)
            ->setRuntime($data->runtime)
            ->setPosterPath($data->posterPath)
            ->setBackdropPath($data->backdropPath)
            ->setImdbId($data->imdbId)
            ->setTmdbId($data->tmdbId);

        if ('en' === $data->locale() || null === $title->getName()) {
            $title->setName($data->name)->setOverview($data->overview);
        }

        foreach ($data->genres as $genreName) {
            $genreSlug = $this->slugger->slug($genreName)->lower()->toString();
            $genre = $this->entityManager->getRepository(Genre::class)->findOneBy(['slug' => $genreSlug])
                ?? new Genre()
                    ->setName($genreName)
                    ->setSlug($genreSlug);

            $title->addGenre($genre);
            $this->entityManager->persist($genre);
        }

        $this->entityManager->persist($title);

        return $title;
    }

    private function findExisting(TitleData $data): ?Title
    {
        $repository = $this->entityManager->getRepository(Title::class);
        $criteria = [
            ['imdbId', $data->imdbId],
            ['tmdbId', $data->tmdbId],
            ['slug', $this->slugger->slug($data->name)->lower()->toString()],
        ];

        foreach ($criteria as [$field, $value]) {
            if (null === $value || '' === $value) {
                continue;
            }

            $title = $repository->findOneBy([$field => $value]);
            if (null !== $title) {
                return $title;
            }
        }

        return null;
    }
}
