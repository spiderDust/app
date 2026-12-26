<?php

declare(strict_types=1);

namespace App\Importer\Provider;

use App\Enum\CreditCategory;
use App\Enum\CreditJob;
use App\Enum\TitleType;
use App\Importer\Dto\CreditData;
use App\Importer\Dto\EpisodeData;
use App\Importer\Dto\MetadataQuery;
use App\Importer\Dto\SeasonData;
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
            (string) $query->type->value,
            $query->tmdbId,
            $query->imdbId,
            $query->name,
            (string) $query->year,
            $language,
        ], static fn (mixed $v): bool => null !== $v && '' !== $v)));

        return $this->cache->get($key, function (ItemInterface $item) use ($query, $language): ?TitleData {
            $data = $this->fetchFromApi($query, $language);
            $item->expiresAfter(null === $data ? 0 : 3600);

            return $data;
        });
    }

    private function fetchFromApi(MetadataQuery $query, string $language): ?TitleData
    {
        $id = $this->resolveId($query, $language);
        if (null === $id) {
            return null;
        }

        if (TitleType::Tv === $query->type) {
            return $this->fetchTv($id, $query->locale, $language);
        }

        return $this->fetchMovie($id, $query->locale, $language);
    }

    private function fetchMovie(string $id, ?string $locale, string $language): ?TitleData
    {
        $movie = $this->client->request('GET', 'movie/'.rawurlencode($id), [
            'query' => ['language' => $language, 'append_to_response' => 'credits,videos'],
        ])->toArray(false);

        $name = $this->nullableString($movie['title'] ?? null);
        if (null === $name) {
            return null;
        }

        $poster = $this->nullableString($movie['poster_path'] ?? null);
        $backdrop = $this->nullableString($movie['backdrop_path'] ?? null);
        $runtime = $movie['runtime'] ?? null;
        $tmdbId = $movie['id'] ?? null;

        return new TitleData(
            name: $name,
            provider: $this->getName(),
            imdbId: $this->nullableString($movie['imdb_id'] ?? null),
            tmdbId: \is_int($tmdbId) || \is_string($tmdbId) ? (string) $tmdbId : null,
            releaseDate: $this->parseDate($movie['release_date'] ?? null),
            runtime: \is_int($runtime) ? $runtime : null,
            posterPath: null !== $poster ? 'https://image.tmdb.org/t/p/w500'.$poster : null,
            genres: $this->parseGenres($movie['genres'] ?? null),
            overview: $this->nullableString($movie['overview'] ?? null),
            originalName: $this->nullableString($movie['original_title'] ?? null),
            backdropPath: null !== $backdrop ? 'https://image.tmdb.org/t/p/w1280'.$backdrop : null,
            locale: $locale,
            credits: $this->parseCredits($movie['credits'] ?? null),
            videos: $this->parseVideos($movie['videos'] ?? null),
            type: TitleType::Movie,
        );
    }

    private function fetchTv(string $id, ?string $locale, string $language): ?TitleData
    {
        $show = $this->client->request('GET', 'tv/'.rawurlencode($id), [
            'query' => ['language' => $language, 'append_to_response' => 'credits,videos,external_ids'],
        ])->toArray(false);

        $name = $this->nullableString($show['name'] ?? null);
        if (null === $name) {
            return null;
        }

        $poster = $this->nullableString($show['poster_path'] ?? null);
        $backdrop = $this->nullableString($show['backdrop_path'] ?? null);
        $tmdbId = $show['id'] ?? null;
        $externalIds = \is_array($show['external_ids'] ?? null) ? $show['external_ids'] : [];

        return new TitleData(
            name: $name,
            provider: $this->getName(),
            imdbId: $this->nullableString($externalIds['imdb_id'] ?? null),
            tmdbId: \is_int($tmdbId) || \is_string($tmdbId) ? (string) $tmdbId : null,
            overview: $this->nullableString($show['overview'] ?? null),
            posterPath: null !== $poster ? 'https://image.tmdb.org/t/p/w500'.$poster : null,
            genres: $this->parseGenres($show['genres'] ?? null),
            originalName: $this->nullableString($show['original_name'] ?? null),
            backdropPath: null !== $backdrop ? 'https://image.tmdb.org/t/p/w1280'.$backdrop : null,
            locale: $locale,
            credits: $this->parseCredits($show['credits'] ?? null),
            videos: $this->parseVideos($show['videos'] ?? null),
            type: TitleType::Tv,
            firstAirDate: $this->parseDate($show['first_air_date'] ?? null),
            lastAirDate: $this->parseDate($show['last_air_date'] ?? null),
            seasons: $this->fetchSeasons($id, $show['seasons'] ?? null, $language),
        );
    }

    /** @return list<SeasonData> */
    private function fetchSeasons(string $showId, mixed $seasonSummaries, string $language): array
    {
        if (!\is_array($seasonSummaries)) {
            return [];
        }

        $seasons = [];
        foreach ($seasonSummaries as $summary) {
            if (!\is_array($summary)) {
                continue;
            }
            $number = $summary['season_number'] ?? null;
            if (!\is_int($number) || $number < 1) {
                continue;
            }

            $detail = $this->client->request('GET', 'tv/'.rawurlencode($showId).'/season/'.$number, [
                'query' => ['language' => $language],
            ])->toArray(false);

            $name = $this->nullableString($detail['name'] ?? null) ?? 'Season '.$number;
            $poster = $this->nullableString($detail['poster_path'] ?? null);

            $seasons[] = new SeasonData(
                seasonNumber: $number,
                name: $name,
                overview: $this->nullableString($detail['overview'] ?? null),
                airDate: $this->parseDate($detail['air_date'] ?? null),
                posterPath: null !== $poster ? 'https://image.tmdb.org/t/p/w500'.$poster : null,
                episodes: $this->parseEpisodes($detail['episodes'] ?? null),
            );
        }

        return $seasons;
    }

    /** @return list<EpisodeData> */
    private function parseEpisodes(mixed $data): array
    {
        if (!\is_array($data)) {
            return [];
        }

        $episodes = [];
        foreach ($data as $episode) {
            if (!\is_array($episode)) {
                continue;
            }
            $number = $episode['episode_number'] ?? null;
            $name = $this->nullableString($episode['name'] ?? null);
            if (!\is_int($number) || null === $name) {
                continue;
            }
            $still = $this->nullableString($episode['still_path'] ?? null);
            $runtime = $episode['runtime'] ?? null;

            $episodes[] = new EpisodeData(
                episodeNumber: $number,
                name: $name,
                overview: $this->nullableString($episode['overview'] ?? null),
                airDate: $this->parseDate($episode['air_date'] ?? null),
                runtime: \is_int($runtime) ? $runtime : null,
                stillPath: null !== $still ? 'https://image.tmdb.org/t/p/w500'.$still : null,
            );
        }

        return $episodes;
    }

    /** @return list<string> */
    private function parseGenres(mixed $genreData): array
    {
        if (!\is_array($genreData)) {
            return [];
        }

        $genres = [];
        foreach ($genreData as $genre) {
            if (!\is_array($genre)) {
                continue;
            }
            $genreName = $this->nullableString($genre['name'] ?? null);
            if (null !== $genreName) {
                $genres[] = $genreName;
            }
        }

        return $genres;
    }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        $date = $this->nullableString($value);
        if (null === $date) {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return false !== $parsed ? $parsed : null;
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

    private function resolveId(MetadataQuery $query, string $language): ?string
    {
        if (null !== $query->tmdbId) {
            return $query->tmdbId;
        }

        $isTv = TitleType::Tv === $query->type;

        if (null !== $query->imdbId && '' !== $query->imdbId) {
            $results = $this->client->request('GET', 'find/'.rawurlencode($query->imdbId), [
                'query' => [
                    'external_source' => 'imdb_id',
                    'language' => $language,
                ],
            ])->toArray(false)[$isTv ? 'tv_results' : 'movie_results'] ?? [];

            return $this->firstResultId($results);
        }

        $results = $this->client->request('GET', $isTv ? 'search/tv' : 'search/movie', [
            'query' => array_filter([
                'query' => $query->name,
                $isTv ? 'first_air_date_year' : 'year' => $query->year,
                'language' => $language,
            ], static fn (mixed $v): bool => null !== $v && '' !== $v),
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
