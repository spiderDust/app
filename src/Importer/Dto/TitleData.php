<?php

declare(strict_types=1);

namespace App\Importer\Dto;

use App\Enum\TitleType;

final readonly class TitleData
{
    /**
     * @param list<string>     $genres
     * @param list<CreditData> $credits
     * @param list<VideoData>  $videos
     * @param list<SeasonData> $seasons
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
        public TitleType $type = TitleType::Movie,
        public ?\DateTimeImmutable $firstAirDate = null,
        public ?\DateTimeImmutable $lastAirDate = null,
        public array $seasons = [],
    ) {
    }

    public function locale(): string
    {
        return $this->locale ?? 'en';
    }
}
