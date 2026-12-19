<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Credit;
use App\Entity\Title;
use App\Enum\CreditCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Credit>
 */
class CreditRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Credit::class);
    }

    /** @return list<Credit> */
    public function findCastByTitle(Title $title): array
    {
        return $this->findBy(
            ['title' => $title, 'category' => CreditCategory::Cast],
            ['billingOrder' => 'ASC'],
        );
    }

    /** @return list<Credit> */
    public function findCrewByTitle(Title $title): array
    {
        return $this->findBy(
            ['title' => $title, 'category' => CreditCategory::Crew],
            ['job' => 'ASC'],
        );
    }
}
