<?php

declare(strict_types=1);

namespace App\Importer;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AutoconfigureTag('app.metadata_provider')]
final readonly class OmdbProvider implements MetadataProviderInterface
{
    public function __construct(
        #[Target('omdb')]
        private HttpClientInterface $client,
        private CacheInterface $cache,
    ) {
    }

    public function getName(): string
    {
        return 'omdb';
    }

    public function supports(MetadataQuery $query): bool
    {
        return null !== $query->imdbId || (null !== $query->name && '' !== $query->name);
    }

    public function fetch(MetadataQuery $query): ?TitleData
    {
        if (!$this->supports($query)) {
            return null;
        }

        $params = array_filter([
            'i' => $query->imdbId,
            't' => $query->name,
            'y' => $query->year,
        ]);
        $key = 'omdb.'.md5(implode('|', array_map(static fn (int|string $value): string => (string) $value, $params)));

        return $this->cache->get($key, function (ItemInterface $item) use ($params): ?TitleData {
            $data = $this->fetchFromApi($params);
            $item->expiresAfter(null === $data ? 0 : 3600);

            return $data;
        });
    }

    /** @param array<string, int|string> $params */
    private function fetchFromApi(array $params): ?TitleData
    {
        $data = $this->client->request('GET', '', ['query' => $params])->toArray(false);
        if (($data['Response'] ?? 'False') === 'False') {
            return null;
        }

        $name = $this->nullableString($data['Title'] ?? null);
        if (null === $name) {
            return null;
        }

        $released = $this->nullableString($data['Released'] ?? null);
        $releaseDate = null;
        if (null !== $released) {
            $parsed = \DateTimeImmutable::createFromFormat('!j M Y', $released);
            if (false !== $parsed) {
                $releaseDate = $parsed;
            }
        }
        $genres = array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) ($data['Genre'] ?? '')),
        )));

        return new TitleData(
            name: $name,
            provider: $this->getName(),
            imdbId: $this->nullableString($data['imdbID'] ?? null),
            releaseDate: $releaseDate,
            runtime: $this->parseRuntime($this->nullableString($data['Runtime'] ?? null)),
            posterPath: $this->nullableString($data['Poster'] ?? null),
            genres: $genres,
            overview: $this->nullableString($data['Plot'] ?? null),
        );
    }

    private function parseRuntime(?string $runtime): ?int
    {
        if (null === $runtime || !preg_match('/^\d+/', $runtime, $matches)) {
            return null;
        }

        return (int) $matches[0];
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
