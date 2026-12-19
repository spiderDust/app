<?php

declare(strict_types=1);

namespace App\Importer;

final readonly class TitleData
{
    /** @param list<string> $genres */
    public function __construct(
        public string $name,
        public string $provider,
        public ?string $imdbId = null,
        public ?string $tmdbId = null,
        public ?string $overview = null,
        public ?\DateTimeImmutable $releaseDate = null,
        public ?int $runtime = null,
        public ?string $posterPath = null,
        public array $genres = [],
        public ?string $originalName = null,
        public ?string $backdropPath = null,
        public ?string $locale = null,
    ) {
    }
}
