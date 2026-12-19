<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[Group('database')]
class LocaleControllerTest extends WebTestCase
{
    use CleansDatabase;

    public function testSwitchLocale(): void
    {
        $client = static::createClient();
        $this->clearDatabase(static::getContainer()->get(EntityManagerInterface::class));

        $client->request('GET', '/locale/fr');
        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('h1', 'Films');

        $client->request('GET', '/locale/en');
        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('h1', 'Movies');
    }
}
