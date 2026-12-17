<?php

declare(strict_types=1);

namespace App\Command;

use App\Importer\MetadataQuery;
use App\Importer\TitleImporter;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:import:title',
    description: 'Import a title from a metadata provider',
)]
final readonly class ImportTitleCommand
{
    public function __construct(private TitleImporter $importer)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('IMDb ID or title name')]
        string $identifier,
        #[Option('Provider name, for example omdb')]
        ?string $provider = null,
        #[Option('Release year')]
        ?int $year = null,
        #[Option('Treat the identifier as an IMDb ID')]
        bool $imdb = false,
    ): int {
        $query = $imdb
            ? new MetadataQuery(imdbId: $identifier)
            : new MetadataQuery(name: $identifier, year: $year);

        $title = $this->importer->import($query, $provider);

        if (null === $title) {
            $io->error(\sprintf('No title found for "%s".', $identifier));

            return Command::FAILURE;
        }

        $io->success(\sprintf('Imported "%s" (%s).', $title->getName(), $title->getSlug()));

        return Command::SUCCESS;
    }
}
