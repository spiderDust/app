<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class TitlePage
{
    /** @param list<TitleListItem> $items */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $pages,
    ) {
    }
}
