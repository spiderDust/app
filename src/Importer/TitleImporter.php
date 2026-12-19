<?php

declare(strict_types=1);

namespace App\Importer;

use App\Cache\CacheKeys;
use App\Entity\Genre;
use App\Entity\Title;
use App\Entity\TitleTranslation;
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
        $slug = $this->slugger->slug((string) ($title->getName() ?? $data->name))->lower()->toString();
        $locale = $data->locale ?? 'en';

        $title
            ->setType(TitleType::Movie)
            ->setSlug($slug)
            ->setOriginalName($data->originalName ?? $data->name)
            ->setReleaseDate($data->releaseDate)
            ->setRuntime($data->runtime)
            ->setPosterPath($data->posterPath)
            ->setBackdropPath($data->backdropPath)
            ->setImdbId($data->imdbId)
            ->setTmdbId($data->tmdbId);

        if ('en' === $locale || null === $title->getName()) {
            $title->setName($data->name)->setOverview($data->overview);
        }

        if ('en' !== $locale) {
            $translation = null;
            foreach ($title->getTitleTranslations() as $existing) {
                if ($existing->getLocale() === $locale) {
                    $translation = $existing;
                    break;
                }
            }
            if (null === $translation) {
                $translation = new TitleTranslation()
                    ->setTitle($title)
                    ->setLocale($locale);
                $this->entityManager->persist($translation);
            }
            $translation->setName($data->name)->setOverview($data->overview);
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
        $this->entityManager->flush();
        foreach (CacheKeys::LOCALES as $supportedLocale) {
            $this->cache->delete(CacheKeys::titleList($supportedLocale));
        }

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
