<?php

declare(strict_types=1);

namespace App\Importer;

use App\Cache\CacheKeys;
use App\Entity\Genre;
use App\Entity\Title;
use App\Enum\TitleType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Cache\CacheInterface;

final readonly class TitleImporter
{
    /** @param iterable<MetadataProviderInterface> $providers */
    public function __construct(
        #[AutowireIterator('app.metadata_provider')]
        private iterable $providers,
        private EntityManagerInterface $entityManager,
        private SluggerInterface $slugger,
        private CacheInterface $cache,
    ) {
    }

    public function import(MetadataQuery $query, ?string $providerName = null): ?Title
    {
        foreach ($this->providers as $provider) {
            if (null !== $providerName && $provider->getName() !== $providerName) {
                continue;
            }
            if (!$provider->supports($query)) {
                continue;
            }

            $data = $provider->fetch($query);
            if (null !== $data) {
                return $this->persist($data);
            }
        }

        return null;
    }

    private function persist(TitleData $data): Title
    {
        $title = $this->findExisting($data) ?? new Title();
        $slug = $this->slugger->slug($data->name)->lower()->toString();

        $title
            ->setType(TitleType::Movie)
            ->setName($data->name)
            ->setSlug($slug)
            ->setOriginalName($data->name)
            ->setOverview($data->overview)
            ->setReleaseDate($data->releaseDate)
            ->setRuntime($data->runtime)
            ->setPosterPath($data->posterPath)
            ->setImdbId($data->imdbId)
            ->setTmdbId($data->tmdbId);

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
        $this->entityManager->flush();
        $this->cache->delete(CacheKeys::TITLES);

        return $title;
    }

    private function findExisting(TitleData $data): ?Title
    {
        $repository = $this->entityManager->getRepository(Title::class);

        if (null !== $data->imdbId) {
            $title = $repository->findOneBy(['imdbId' => $data->imdbId]);
            if (null !== $title) {
                return $title;
            }
        }

        if (null !== $data->tmdbId) {
            $title = $repository->findOneBy(['tmdbId' => $data->tmdbId]);
            if (null !== $title) {
                return $title;
            }
        }

        return $repository->findOneBy(['slug' => $this->slugger->slug($data->name)->lower()->toString()]);
    }
}
