<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Bookmark;
use App\Entity\Comment;
use App\Entity\Credit;
use App\Entity\Episode;
use App\Entity\Genre;
use App\Entity\Person;
use App\Entity\ResetPasswordRequest;
use App\Entity\Season;
use App\Entity\Title;
use App\Entity\TitleCollection;
use App\Entity\TitleTranslation;
use App\Entity\TitleVideo;
use App\Entity\User;
use App\Entity\UserList;
use App\Entity\WatchedTitle;
use Doctrine\ORM\EntityManagerInterface;

trait CleansDatabase
{
    protected function clearDatabase(EntityManagerInterface $em): void
    {
        $filters = $em->getFilters();
        $softDeleteEnabled = $filters->isEnabled('soft_delete');
        if ($softDeleteEnabled) {
            $filters->disable('soft_delete');
        }

        try {
            foreach ([
                Comment::class,
                Bookmark::class,
                WatchedTitle::class,
                UserList::class,
                ResetPasswordRequest::class,
                User::class,
                Credit::class,
                Person::class,
                TitleVideo::class,
                Episode::class,
                Season::class,
                TitleTranslation::class,
                Title::class,
                Genre::class,
                TitleCollection::class,
            ] as $class) {
                foreach ($em->getRepository($class)->findAll() as $entity) {
                    $em->remove($entity);
                }
            }

            $em->flush();
        } finally {
            if ($softDeleteEnabled) {
                $filters->enable('soft_delete');
            }
        }
    }
}
