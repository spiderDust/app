<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Cache\CacheKeys;
use App\Entity\Title;
use App\Entity\TitleTranslation;
use App\Enum\TitleType;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Contracts\Cache\CacheInterface;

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

    public function testHomeShowsTranslatedTitle(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setImdbId('tt0090605');
        $translation = new TitleTranslation()
            ->setTitle($title)
            ->setLocale('fr')
            ->setName('Aliens, le retour')
            ->setOverview('Ripley retourne sur LV-426.');

        $em->persist($title);
        $em->persist($translation);
        $em->flush();

        $cache = static::getContainer()->get(CacheInterface::class);
        foreach (CacheKeys::LOCALES as $locale) {
            $cache->delete(CacheKeys::titleList($locale));
        }

        $client->request('GET', '/locale/fr');
        $client->followRedirect();

        self::assertSelectorTextContains('.movie-card', 'Aliens, le retour');
    }

    public function testDetailPageShowsTranslatedTitle(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setOverview('Ripley returns to LV-426.')
            ->setImdbId('tt0090605');
        $translation = new TitleTranslation()
            ->setTitle($title)
            ->setLocale('fr')
            ->setName('Aliens, le retour')
            ->setOverview('Ripley retourne sur LV-426.');

        $em->persist($title);
        $em->persist($translation);
        $em->flush();

        $client->request('GET', '/locale/fr');
        $client->request('GET', '/title/'.$title->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('title', 'Aliens, le retour');
        self::assertSelectorTextContains('h1', 'Aliens, le retour');
        self::assertSelectorTextContains('body', 'Ripley retourne sur LV-426.');
    }
}
