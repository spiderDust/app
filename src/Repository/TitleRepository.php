<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\TitleFilter;
use App\Dto\TitleListItem;
use App\Dto\TitlePage;
use App\Entity\Title;
use App\Enum\TitleSort;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Title>
 */
class TitleRepository extends ServiceEntityRepository
{
    public const int PAGE_SIZE = 24;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Title::class);
    }

    /** @return list<TitleListItem> */
    public function findSimilar(Title $title, string $locale = 'en', int $limit = 6): array
    {
        if (null !== $title->getCollection()) {
            $qb = $this->createQueryBuilder('t')
                ->where('t.collection = :collection')
                ->andWhere('t.id != :id')
                ->setParameter('collection', $title->getCollection())
                ->setParameter('id', $title->getId());
        } else {
            $genreIds = $title->getGenres()->map(static fn (\App\Entity\Genre $g) => $g->getId())->toArray();
            if ([] === $genreIds) {
                return [];
            }
            $qb = $this->createQueryBuilder('t')
                ->innerJoin('t.genres', 'sg')
                ->where('sg.id IN (:genres)')
                ->andWhere('t.id != :id')
                ->setParameter('genres', $genreIds)
                ->setParameter('id', $title->getId())
                ->groupBy('t.id');
        }

        /** @var list<TitleListItem> $result */
        $result = $qb
            ->select(\sprintf(
                'NEW %s(t.id, COALESCE(tr.name, t.name), t.releaseDate, t.runtime, COALESCE(tr.overview, t.overview), t.type, t.posterPath, t.imdbId, c.name, NULL, t.firstAirDate)',
                TitleListItem::class,
            ))
            ->leftJoin('t.collection', 'c')
            ->leftJoin('t.titleTranslations', 'tr', Join::WITH, 'tr.locale = :locale')
            ->setParameter('locale', $locale)
            ->addSelect('COALESCE(t.releaseDate, t.firstAirDate) AS HIDDEN sortDate')
            ->orderBy('sortDate', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $result;
    }

    /** @return list<TitleListItem> */
    public function getTitles(string $locale = 'en'): array
    {
        return $this->findPage(new TitleFilter(), $locale, 0)->items;
    }

    public function findPage(TitleFilter $filter, string $locale = 'en', int $limit = self::PAGE_SIZE): TitlePage
    {
        $countQb = $this->createFilteredQueryBuilder($filter, $locale)
            ->select('COUNT(DISTINCT t.id)');
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        if (0 === $total) {
            return new TitlePage(items: [], total: 0, page: 1, pages: 1);
        }

        $effectiveLimit = $limit > 0 ? $limit : $total;
        $pages = max(1, (int) ceil($total / $effectiveLimit));
        $page = min($filter->pageNumber(), $pages);

        $idsQb = $this->createFilteredQueryBuilder($filter, $locale)
            ->select('t.id')
            ->groupBy('t.id')
            ->addGroupBy('tr.name');

        match ($filter->sortBy()) {
            TitleSort::Name => $idsQb
                ->addSelect('COALESCE(tr.name, t.name) AS HIDDEN sortName')
                ->orderBy('sortName', \SortDirection::Ascending)
                ->addOrderBy('t.id', \SortDirection::Ascending),
            TitleSort::Recent => $idsQb
                ->orderBy('t.createdAt', \SortDirection::Descending)
                ->addOrderBy('t.id', \SortDirection::Descending),
            TitleSort::ReleaseDate => $idsQb
                ->addSelect('COALESCE(t.releaseDate, t.firstAirDate) AS HIDDEN sortDate')
                ->orderBy('sortDate', \SortDirection::Descending)
                ->addOrderBy('t.id', \SortDirection::Ascending),
        };

        if ($limit > 0) {
            $idsQb
                ->setFirstResult(($page - 1) * $limit)
                ->setMaxResults($limit);
        }

        /** @var list<array{id: int}> $idRows */
        $idRows = $idsQb->getQuery()->getArrayResult();
        $ids = array_column($idRows, 'id');

        if ([] === $ids) {
            return new TitlePage(items: [], total: $total, page: $page, pages: $pages);
        }

        /** @var list<TitleListItem> $rows */
        $rows = $this->createQueryBuilder('t')
            ->select(\sprintf(
                'NEW %s(t.id, COALESCE(tr.name, t.name), t.releaseDate, t.runtime, COALESCE(tr.overview, t.overview), t.type, t.posterPath, t.imdbId, c.name, g.name, t.firstAirDate)',
                TitleListItem::class,
            ))
            ->leftJoin('t.collection', 'c')
            ->leftJoin('t.genres', 'g')
            ->leftJoin('t.titleTranslations', 'tr', Join::WITH, 'tr.locale = :locale')
            ->where('t.id IN (:ids)')
            ->setParameter('locale', $locale)
            ->setParameter('ids', $ids)
            ->addOrderBy('g.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        $byId = [];
        foreach ($rows as $row) {
            if (!isset($byId[$row->id])) {
                $byId[$row->id] = $row;
                continue;
            }

            foreach ($row->getGenres() as $genre) {
                $byId[$row->id]->addGenre($genre);
            }
        }

        $items = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $items[] = $byId[$id];
            }
        }

        return new TitlePage(items: $items, total: $total, page: $page, pages: $pages);
    }

    private function createFilteredQueryBuilder(TitleFilter $filter, string $locale): QueryBuilder
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.titleTranslations', 'tr', Join::WITH, 'tr.locale = :locale')
            ->setParameter('locale', $locale);

        if (null !== $q = $filter->searchTerm()) {
            $escaped = addcslashes(mb_strtolower($q), '\\%_');
            $qb
                ->andWhere("LOWER(COALESCE(tr.name, t.name)) LIKE :q ESCAPE '\\' OR LOWER(t.name) LIKE :q ESCAPE '\\'")
                ->setParameter('q', '%'.$escaped.'%');
        }

        if (null !== $type = $filter->titleType()) {
            $qb
                ->andWhere('t.type = :type')
                ->setParameter('type', $type);
        }

        if (null !== $genre = $filter->genreSlug()) {
            $qb
                ->innerJoin('t.genres', 'fg')
                ->andWhere('fg.slug = :genre')
                ->setParameter('genre', $genre);
        }

        if (null !== $collection = $filter->collectionSlug()) {
            $qb
                ->innerJoin('t.collection', 'fc')
                ->andWhere('fc.slug = :collection')
                ->setParameter('collection', $collection);
        }

        if (null !== $year = $filter->releaseYear()) {
            $qb
                ->andWhere('COALESCE(t.releaseDate, t.firstAirDate) >= :yearStart')
                ->andWhere('COALESCE(t.releaseDate, t.firstAirDate) < :yearEnd')
                ->setParameter('yearStart', new \DateTimeImmutable($year.'-01-01'))
                ->setParameter('yearEnd', new \DateTimeImmutable(($year + 1).'-01-01'));
        }

        return $qb;
    }
}
