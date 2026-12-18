<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Title;
use App\Entity\User;
use App\Entity\WatchedTitle;
use App\Enum\WatchedStatus;
use PHPUnit\Framework\TestCase;

class WatchedTitleTest extends TestCase
{
    public function testStatusDefaultsToWishlist(): void
    {
        $watched = new WatchedTitle();

        self::assertSame(WatchedStatus::Wishlist, $watched->getStatus());
    }

    public function testStatusCanBeChanged(): void
    {
        $watched = new WatchedTitle();
        $watched->setStatus(WatchedStatus::Watching);

        self::assertSame(WatchedStatus::Watching, $watched->getStatus());
    }

    public function testOwnerAndTitleAreSet(): void
    {
        $owner = new User()->setEmail('viewer@example.com');
        $title = new Title()->setName('Aliens')->setSlug('aliens');
        $watched = new WatchedTitle()
            ->setOwner($owner)
            ->setTitle($title);

        self::assertSame($owner, $watched->getOwner());
        self::assertSame($title, $watched->getTitle());
    }
}
