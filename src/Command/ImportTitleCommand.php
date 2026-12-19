<?php

declare(strict_types=1);

namespace App\Command;

use App\Importer\Dto\MetadataQuery;
use App\Importer\TitleImporter;
use App\Message\ImportTitle;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:import:title',
    description: 'Queue a title import from a metadata provider',
)]
final readonly class ImportTitleCommand
{
    public function __construct(
        private MessageBusInterface $bus,
        private TitleImporter $importer,
    ) {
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
        #[Option('Import in the current process instead of queueing')]
        bool $sync = false,
        #[Option('Locale, for example fr')]
        ?string $locale = null,
    ): int {
        $query = $imdb
            ? new MetadataQuery(imdbId: $identifier, locale: $locale)
            : new MetadataQuery(name: $identifier, year: $year, locale: $locale);

        if ($sync) {
            $title = $this->importer->import($query, $provider);
            if (null === $title) {
                $io->error(\sprintf('No title found for "%s".', $identifier));

                return Command::FAILURE;
            }
            $io->success(\sprintf('Imported "%s" (%s).', $title->getName(), $title->getSlug()));

            return Command::SUCCESS;
        }

        $this->bus->dispatch(new ImportTitle($identifier, $provider, $year, $imdb, $locale));
        $io->success(\sprintf('Queued import for "%s".', $identifier));

        return Command::SUCCESS;
    }
}
