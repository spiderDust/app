<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Genre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Genre>
 */
class GenreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Genre::class);
    }

    /** @return list<Genre> */
    public function findWithTitles(): array
    {
        /** @var list<Genre> $result */
        $result = $this->createQueryBuilder('g')
            ->innerJoin('g.titles', 't')
            ->orderBy('g.name', \SortDirection::Ascending)
            ->distinct()
            ->getQuery()
            ->getResult();

        return $result;
    }
}
