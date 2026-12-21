<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\TitleSort;
use App\Enum\TitleType;

final readonly class TitleFilter
{
    public function __construct(
        public ?string $q = null,
        public ?string $type = null,
        public ?string $genre = null,
        public ?string $collection = null,
        public ?string $year = null,
        public ?string $sort = null,
        public ?string $page = null,
    ) {
    }

    public function searchTerm(): ?string
    {
        if (null === $this->q) {
            return null;
        }

        $trimmed = trim($this->q);

        return '' === $trimmed ? null : $trimmed;
    }

    public function titleType(): ?TitleType
    {
        if (null === $this->type || '' === trim($this->type)) {
            return null;
        }

        return TitleType::fromName($this->type);
    }

    public function genreSlug(): ?string
    {
        if (null === $this->genre) {
            return null;
        }

        $trimmed = trim($this->genre);

        return '' === $trimmed ? null : $trimmed;
    }

    public function collectionSlug(): ?string
    {
        if (null === $this->collection) {
            return null;
        }

        $trimmed = trim($this->collection);

        return '' === $trimmed ? null : $trimmed;
    }

    public function releaseYear(): ?int
    {
        if (null === $this->year) {
            return null;
        }

        $trimmed = trim($this->year);
        if (!ctype_digit($trimmed)) {
            return null;
        }

        $year = (int) $trimmed;

        return $year >= 1888 && $year <= 2100 ? $year : null;
    }

    public function sortBy(): TitleSort
    {
        return TitleSort::fromName($this->sort);
    }

    public function pageNumber(): int
    {
        if (null === $this->page) {
            return 1;
        }

        $trimmed = trim($this->page);
        if (!ctype_digit($trimmed)) {
            return 1;
        }

        return max(1, (int) $trimmed);
    }

    public function isDefault(): bool
    {
        return null === $this->searchTerm()
            && null === $this->titleType()
            && null === $this->genreSlug()
            && null === $this->collectionSlug()
            && null === $this->releaseYear()
            && TitleSort::ReleaseDate === $this->sortBy()
            && 1 === $this->pageNumber();
    }

    /** @return array<string, int|string> */
    public function toQueryParams(?int $page = null): array
    {
        $params = [];

        if (null !== $this->searchTerm()) {
            $params['q'] = $this->searchTerm();
        }
        if (null !== $this->titleType()) {
            $params['type'] = strtolower($this->titleType()->name);
        }
        if (null !== $this->genreSlug()) {
            $params['genre'] = $this->genreSlug();
        }
        if (null !== $this->collectionSlug()) {
            $params['collection'] = $this->collectionSlug();
        }
        if (null !== $this->releaseYear()) {
            $params['year'] = $this->releaseYear();
        }
        if (TitleSort::ReleaseDate !== $this->sortBy()) {
            $params['sort'] = $this->sortBy()->value;
        }

        $targetPage = $page ?? $this->pageNumber();
        if ($targetPage > 1) {
            $params['page'] = $targetPage;
        }

        return $params;
    }
}
