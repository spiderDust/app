<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Message\ImportTitle;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\MessengerAssertionsTrait;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class ImportTitleCommandTest extends KernelTestCase
{
    use MessengerAssertionsTrait;

    public function testQueuesImportMessage(): void
    {
        $application = new Application(self::bootKernel());
        $tester = new CommandTester($application->find('app:import:title'));

        $tester->execute([
            'identifier' => 'tt0088763',
            '--imdb' => true,
            '--provider' => 'omdb',
        ]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertQueuedMessageCount(1, 'async', ImportTitle::class);
    }
}
