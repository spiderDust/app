<?php

declare(strict_types=1);

namespace App\Importer\Provider;

use App\Importer\Dto\MetadataQuery;
use App\Importer\Dto\TitleData;

interface MetadataProviderInterface
{
    public function getName(): string;

    public function supports(MetadataQuery $query): bool;

    public function fetch(MetadataQuery $query): ?TitleData;
}
