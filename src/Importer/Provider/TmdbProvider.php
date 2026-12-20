<?php

declare(strict_types=1);

namespace App\Importer\Provider;

use App\Enum\CreditCategory;
use App\Enum\CreditJob;
use App\Importer\Dto\CreditData;
use App\Importer\Dto\MetadataQuery;
use App\Importer\Dto\TitleData;
use App\Importer\Dto\VideoData;
use App\Importer\Support\NormalizesNullableStrings;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AutoconfigureTag('app.metadata_provider')]
final readonly class TmdbProvider implements MetadataProviderInterface
{
    use NormalizesNullableStrings;

    private const int CAST_LIMIT = 20;
    private const int CREW_LIMIT = 12;
    private const int VIDEO_LIMIT = 10;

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
        return null !== $query->tmdbId
            || (null !== $query->imdbId && '' !== $query->imdbId)
            || (null !== $query->name && '' !== $query->name);
    }

    public function fetch(MetadataQuery $query): ?TitleData
    {
        if (!$this->supports($query)) {
            return null;
        }

        $language = $this->language($query->locale);
        $key = 'tmdb.'.md5(implode('|', array_filter([
            $query->tmdbId,
            $query->imdbId,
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
        $id = $this->resolveMovieId($query, $language);
        if (null === $id) {
            return null;
        }

        $movie = $this->client->request('GET', 'movie/'.rawurlencode($id), [
            'query' => ['language' => $language, 'append_to_response' => 'credits,videos'],
        ])->toArray(false);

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

        $credits = $this->parseCredits($movie['credits'] ?? null);
        $videos = $this->parseVideos($movie['videos'] ?? null);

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
            credits: $credits,
            videos: $videos,
        );
    }

    /** @return list<CreditData> */
    private function parseCredits(mixed $data): array
    {
        if (!\is_array($data)) {
            return [];
        }

        $credits = [];
        $cast = $data['cast'] ?? [];
        if (\is_array($cast)) {
            foreach (\array_slice($cast, 0, self::CAST_LIMIT) as $index => $person) {
                if (!\is_array($person)) {
                    continue;
                }
                $name = $this->nullableString($person['name'] ?? null);
                if (null === $name) {
                    continue;
                }
                $profile = $this->nullableString($person['profile_path'] ?? null);
                $personId = $person['id'] ?? null;
                $order = $person['order'] ?? null;

                $credits[] = new CreditData(
                    personName: $name,
                    category: CreditCategory::Cast,
                    characterName: $this->nullableString($person['character'] ?? null),
                    billingOrder: \is_int($order) ? $order : $index + 1,
                    personTmdbId: \is_int($personId) || \is_string($personId) ? (string) $personId : null,
                    profilePath: null !== $profile ? 'https://image.tmdb.org/t/p/w185'.$profile : null,
                );
            }
        }

        $crew = $data['crew'] ?? [];
        if (\is_array($crew)) {
            $added = 0;
            foreach ($crew as $person) {
                if ($added >= self::CREW_LIMIT) {
                    break;
                }
                if (!\is_array($person)) {
                    continue;
                }
                $name = $this->nullableString($person['name'] ?? null);
                $job = CreditJob::fromTmdbJob($this->nullableString($person['job'] ?? null) ?? '');
                if (null === $name || null === $job) {
                    continue;
                }
                $profile = $this->nullableString($person['profile_path'] ?? null);
                $personId = $person['id'] ?? null;

                $credits[] = new CreditData(
                    personName: $name,
                    category: CreditCategory::Crew,
                    job: $job,
                    personTmdbId: \is_int($personId) || \is_string($personId) ? (string) $personId : null,
                    profilePath: null !== $profile ? 'https://image.tmdb.org/t/p/w185'.$profile : null,
                );
                ++$added;
            }
        }

        return $credits;
    }

    /** @return list<VideoData> */
    private function parseVideos(mixed $data): array
    {
        if (!\is_array($data)) {
            return [];
        }

        $results = $data['results'] ?? [];
        if (!\is_array($results)) {
            return [];
        }

        $videos = [];
        foreach ($results as $video) {
            if (\count($videos) >= self::VIDEO_LIMIT) {
                break;
            }
            if (!\is_array($video)) {
                continue;
            }

            $name = $this->nullableString($video['name'] ?? null);
            $type = $this->nullableString($video['type'] ?? null);
            $site = $this->nullableString($video['site'] ?? null);
            $key = $this->nullableString($video['key'] ?? null);
            if (null === $name || null === $type || null === $key) {
                continue;
            }

            $url = match ($site) {
                'YouTube' => 'https://www.youtube.com/watch?v='.rawurlencode($key),
                'Vimeo' => 'https://vimeo.com/'.rawurlencode($key),
                default => null,
            };
            if (null === $url) {
                continue;
            }

            $videos[] = new VideoData(name: $name, url: $url, type: $type);
        }

        return $videos;
    }

    private function resolveMovieId(MetadataQuery $query, string $language): ?string
    {
        if (null !== $query->tmdbId) {
            return $query->tmdbId;
        }

        if (null !== $query->imdbId && '' !== $query->imdbId) {
            $results = $this->client->request('GET', 'find/'.rawurlencode($query->imdbId), [
                'query' => [
                    'external_source' => 'imdb_id',
                    'language' => $language,
                ],
            ])->toArray(false)['movie_results'] ?? [];

            return $this->firstResultId($results);
        }

        $results = $this->client->request('GET', 'search/movie', [
            'query' => array_filter([
                'query' => $query->name,
                'year' => $query->year,
                'language' => $language,
            ]),
        ])->toArray(false)['results'] ?? [];

        return $this->firstResultId($results);
    }

    private function firstResultId(mixed $results): ?string
    {
        if (!\is_array($results) || [] === $results) {
            return null;
        }

        $first = $results[0];
        $id = \is_array($first) ? ($first['id'] ?? null) : null;

        return \is_int($id) || \is_string($id) ? (string) $id : null;
    }

    private function language(?string $locale): string
    {
        return match ($locale) {
            'fr' => 'fr-FR',
            default => 'en-US',
        };
    }
}
