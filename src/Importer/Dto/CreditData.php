<?php

declare(strict_types=1);

namespace App\Importer\Dto;

use App\Enum\CreditCategory;
use App\Enum\CreditJob;

final readonly class CreditData
{
    public function __construct(
        public string $personName,
        public CreditCategory $category,
        public ?CreditJob $job = null,
        public ?string $characterName = null,
        public ?int $billingOrder = null,
        public ?string $personTmdbId = null,
        public ?string $profilePath = null,
    ) {
    }
}
