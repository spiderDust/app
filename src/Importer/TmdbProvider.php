<?php

declare(strict_types=1);

namespace App\Importer;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AutoconfigureTag('app.metadata_provider')]
final readonly class TmdbProvider implements MetadataProviderInterface
{
    public function __construct(
        #[Target('tmdb')]
        private HttpClientInterface $client,
        private CacheInterface $cache,
    ) {
    }

    public function getName(): string
    {
        return 'tmdb';
    }

    public function supports(MetadataQuery $query): bool
    {
        return null !== $query->tmdbId || (null !== $query->name && '' !== $query->name);
    }

    public function fetch(MetadataQuery $query): ?TitleData
    {
        if (!$this->supports($query)) {
            return null;
        }

        $language = $this->language($query->locale);
        $key = 'tmdb.'.md5(implode('|', array_filter([
            $query->tmdbId,
            $query->name,
            (string) $query->year,
            $language,
        ])));

        return $this->cache->get($key, function (ItemInterface $item) use ($query, $language): ?TitleData {
            $data = $this->fetchFromApi($query, $language);
            $item->expiresAfter(null === $data ? 0 : 3600);

            return $data;
        });
    }

    private function fetchFromApi(MetadataQuery $query, string $language): ?TitleData
    {
        if (null !== $query->tmdbId) {
            $movie = $this->client->request('GET', 'movie/'.rawurlencode($query->tmdbId), [
                'query' => ['language' => $language],
            ])->toArray(false);
        } else {
            $results = $this->client->request('GET', 'search/movie', [
                'query' => array_filter([
                    'query' => $query->name,
                    'year' => $query->year,
                    'language' => $language,
                ]),
            ])->toArray(false)['results'] ?? [];

            if (!\is_array($results) || [] === $results) {
                return null;
            }

            $first = $results[0];
            $id = \is_array($first) ? ($first['id'] ?? null) : null;
            if (!\is_int($id) && !\is_string($id)) {
                return null;
            }

            $movie = $this->client->request('GET', 'movie/'.rawurlencode((string) $id), [
                'query' => ['language' => $language],
            ])->toArray(false);
        }

        $name = $this->nullableString($movie['title'] ?? null);
        if (null === $name) {
            return null;
        }

        $releaseDate = null;
        $date = $this->nullableString($movie['release_date'] ?? null);
        if (null !== $date) {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (false !== $parsed) {
                $releaseDate = $parsed;
            }
        }

        $genres = [];
        $genreData = $movie['genres'] ?? [];
        if (\is_array($genreData)) {
            foreach ($genreData as $genre) {
                if (!\is_array($genre)) {
                    continue;
                }
                $genreName = $this->nullableString($genre['name'] ?? null);
                if (null !== $genreName) {
                    $genres[] = $genreName;
                }
            }
        }

        $poster = $this->nullableString($movie['poster_path'] ?? null);
        $backdrop = $this->nullableString($movie['backdrop_path'] ?? null);
        $runtime = $movie['runtime'] ?? null;
        $id = $movie['id'] ?? null;

        return new TitleData(
            name: $name,
            provider: $this->getName(),
            imdbId: $this->nullableString($movie['imdb_id'] ?? null),
            tmdbId: \is_int($id) || \is_string($id) ? (string) $id : null,
            releaseDate: $releaseDate,
            runtime: \is_int($runtime) ? $runtime : null,
            posterPath: null !== $poster ? 'https://image.tmdb.org/t/p/w500'.$poster : null,
            genres: $genres,
            overview: $this->nullableString($movie['overview'] ?? null),
            originalName: $this->nullableString($movie['original_title'] ?? null),
            backdropPath: null !== $backdrop ? 'https://image.tmdb.org/t/p/w1280'.$backdrop : null,
            locale: $query->locale,
        );
    }

    private function language(?string $locale): string
    {
        return match ($locale) {
            'fr' => 'fr-FR',
            default => 'en-US',
        };
    }

    private function nullableString(mixed $value): ?string
    {
        if (null === $value || '' === $value || 'N/A' === $value) {
            return null;
        }

        if (\is_string($value)) {
            return $value;
        }

        if (\is_int($value) || \is_float($value)) {
            return (string) $value;
        }

        return null;
    }
}
