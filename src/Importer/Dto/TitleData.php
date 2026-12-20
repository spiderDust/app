<?php

declare(strict_types=1);

namespace App\Importer\Dto;

final readonly class TitleData
{
    /**
     * @param list<string>     $genres
     * @param list<CreditData> $credits
     * @param list<VideoData>  $videos
     */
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
        public array $credits = [],
        public array $videos = [],
    ) {
    }

    public function locale(): string
    {
        return $this->locale ?? 'en';
    }
}
