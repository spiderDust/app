<?php

declare(strict_types=1);

namespace App\Tests\Controller\Account;

use App\Entity\Bookmark;
use App\Entity\Comment;
use App\Entity\Title;
use App\Entity\User;
use App\Entity\UserList;
use App\Entity\WatchedTitle;
use App\Enum\TitleType;
use App\Enum\WatchedStatus;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Group('database')]
class AccountControllerTest extends WebTestCase
{
    use CleansDatabase;

    public function testAccountRequiresLogin(): void
    {
        $client = static::createClient();
        $this->clearDatabase(static::getContainer()->get(EntityManagerInterface::class));

        $client->request('GET', '/account');

        self::assertResponseRedirects('/login');
    }

    public function testAccountShowsPersonalData(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $user = $this->createUser($em);
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setImdbId('tt0090605');
        $watched = new WatchedTitle()
            ->setOwner($user)
            ->setTitle($title)
            ->setStatus(WatchedStatus::Watching)
            ->setNote('Halfway through');
        $bookmark = new Bookmark()->setOwner($user)->setTitle($title);
        $list = new UserList()->setOwner($user)->setName('Favourites')->setSlug('favourites');
        $comment = new Comment()->setOwner($user)->setTitle($title)->setBody('Great sequel.');

        foreach ([$title, $watched, $bookmark, $list, $comment] as $entity) {
            $em->persist($entity);
        }
        $em->flush();
        $em->clear();
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'viewer@example.com'])
            ?? throw new \LogicException('User not found.');

        $client->loginUser($user);
        $client->request('GET', '/account');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Aliens');
        self::assertSelectorTextContains('body', 'Favourites');
        self::assertSelectorTextContains('body', 'Great sequel.');
    }

    public function testToggleWatchedAndBookmark(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $user = $this->createUser($em);
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setImdbId('tt0090605');
        $em->persist($title);
        $em->flush();

        $client->loginUser($user);
        $crawler = $client->request('GET', '/title/'.$title->getId());
        $token = $crawler->filter('form[action*="watched"] input[name="_token"]')->attr('value');

        $client->request('POST', '/account/watched/'.$title->getId(), [
            '_token' => $token,
        ]);

        self::assertResponseRedirects('/title/'.$title->getId());
        self::assertCount(1, $em->getRepository(WatchedTitle::class)->findAll());

        $client->request('POST', '/account/bookmarks/'.$title->getId(), [
            '_token' => $token,
        ]);

        self::assertResponseRedirects('/title/'.$title->getId());
        self::assertCount(1, $em->getRepository(Bookmark::class)->findAll());
    }

    private function createUser(EntityManagerInterface $em): User
    {
        $user = new User()->setEmail('viewer@example.com');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, 'password'));

        $em->persist($user);
        $em->flush();

        return $user;
    }
}
