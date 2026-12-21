<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\TitleType;

final class TitleListItem
{
    /** @var list<string> */
    private array $genres = [];

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?\DateTimeImmutable $releaseDate,
        public readonly ?int $runtime,
        public readonly ?string $overview,
        public readonly ?TitleType $type,
        public readonly ?string $posterPath,
        public readonly ?string $imdbId,
        public readonly ?string $collection = null,
        ?string $genre = null,
        public readonly ?\DateTimeImmutable $firstAirDate = null,
    ) {
        if (null !== $genre) {
            $this->genres[] = $genre;
        }
    }

    public function getYear(): ?string
    {
        return ($this->releaseDate ?? $this->firstAirDate)?->format('Y');
    }

    /** @return list<string> */
    public function getGenres(): array
    {
        return $this->genres;
    }

    public function addGenre(string $genre): void
    {
        if (!\in_array($genre, $this->genres, true)) {
            $this->genres[] = $genre;
        }
    }
}
