<?php

declare(strict_types=1);

namespace App\Importer\Sync;

use App\Entity\Credit;
use App\Entity\Person;
use App\Entity\Title;
use App\Importer\Dto\CreditData;
use App\Importer\Dto\TitleData;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CreditSynchronizer
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function sync(Title $title, TitleData $data): void
    {
        foreach ($data->credits as $creditData) {
            $person = $this->findOrCreatePerson($creditData);
            $credit = $this->entityManager->getRepository(Credit::class)->findOneBy([
                'title' => $title,
                'person' => $person,
                'category' => $creditData->category,
            ]);

            if (null === $credit) {
                $credit = new Credit()
                    ->setTitle($title)
                    ->setPerson($person)
                    ->setCategory($creditData->category);
                $this->entityManager->persist($credit);
            }

            $credit
                ->setCharacterName($creditData->characterName)
                ->setJob($creditData->job)
                ->setBillingOrder($creditData->billingOrder);
        }
    }

    private function findOrCreatePerson(CreditData $data): Person
    {
        $repository = $this->entityManager->getRepository(Person::class);

        if (null !== $data->personTmdbId) {
            $person = $repository->findOneBy(['tmdbId' => $data->personTmdbId]);
            if (null !== $person) {
                return $this->backfillPerson($person, $data);
            }
        }

        $person = $repository->findOneBy(['name' => $data->personName]);
        if (null !== $person) {
            return $this->backfillPerson($person, $data);
        }

        $person = new Person()
            ->setName($data->personName)
            ->setTmdbId($data->personTmdbId)
            ->setProfilePath($data->profilePath);
        $this->entityManager->persist($person);

        return $person;
    }

    private function backfillPerson(Person $person, CreditData $data): Person
    {
        if (null === $person->getTmdbId() && null !== $data->personTmdbId) {
            $person->setTmdbId($data->personTmdbId);
        }

        if (null === $person->getProfilePath() && null !== $data->profilePath) {
            $person->setProfilePath($data->profilePath);
        }

        return $person;
    }
}
