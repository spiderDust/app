<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\TitleListItem;
use App\Entity\Title;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Title>
 */
class TitleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Title::class);
    }

    /** @return list<TitleListItem> */
    public function getTitles(string $locale = 'en'): array
    {
        /** @var list<TitleListItem> $rows */
        $rows = $this->createQueryBuilder('t')
            ->select(\sprintf(
                'NEW %s(t.id, COALESCE(tr.name, t.name), t.releaseDate, t.runtime, COALESCE(tr.overview, t.overview), t.type, t.posterPath, t.imdbId, c.name, g.name)',
                TitleListItem::class,
            ))
            ->leftJoin('t.collection', 'c')
            ->leftJoin('t.genres', 'g')
            ->leftJoin('t.titleTranslations', 'tr', Join::WITH, 'tr.locale = :locale')
            ->setParameter('locale', $locale)
            ->where('t.deletedAt IS NULL')
            ->orderBy('t.releaseDate', \SortDirection::Descending)
            ->addOrderBy('t.id', \SortDirection::Ascending)
            ->addOrderBy('g.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        $titles = [];
        foreach ($rows as $row) {
            if (!isset($titles[$row->id])) {
                $titles[$row->id] = $row;
                continue;
            }

            foreach ($row->getGenres() as $genre) {
                $titles[$row->id]->addGenre($genre);
            }
        }

        return array_values($titles);
    }

    //    /**
    //     * @return Title[] Returns an array of Title objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Title
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
