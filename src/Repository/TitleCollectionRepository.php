<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TitleCollection;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TitleCollection>
 */
class TitleCollectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TitleCollection::class);
    }

    /** @return list<TitleCollection> */
    public function findWithTitles(): array
    {
        /** @var list<TitleCollection> $result */
        $result = $this->createQueryBuilder('c')
            ->innerJoin('c.titles', 't')
            ->orderBy('c.name', \SortDirection::Ascending)
            ->distinct()
            ->getQuery()
            ->getResult();

        return $result;
    }
}
