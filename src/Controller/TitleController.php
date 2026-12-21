<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cache\CacheKeys;
use App\Dto\TitleFilter;
use App\Dto\TitleListItem;
use App\Dto\TitlePage;
use App\Entity\Title;
use App\Repository\CreditRepository;
use App\Repository\GenreRepository;
use App\Repository\TitleCollectionRepository;
use App\Repository\TitleRepository;
use App\Repository\TitleTranslationRepository;
use Psr\Cache\InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

final class TitleController extends AbstractController
{
    public function __construct(
        private readonly TitleRepository $titles,
        private readonly CacheInterface $cache,
        private readonly CreditRepository $credits,
        private readonly TitleTranslationRepository $translations,
        private readonly GenreRepository $genres,
        private readonly TitleCollectionRepository $collections,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Route('/', name: 'app_home')]
    #[Cache(maxage: 300, smaxage: 300, public: true)]
    public function index(
        Request $request,
        #[MapQueryString] TitleFilter $filter = new TitleFilter(),
    ): Response {
        $locale = $request->getLocale();

        if ($filter->isDefault()) {
            /** @var list<TitleListItem> $items */
            $items = $this->cache->get(CacheKeys::titleList($locale), function (ItemInterface $item) use ($locale): array {
                $item->expiresAfter(300);

                return $this->titles->findPage(new TitleFilter(), $locale)->items;
            });
            $total = $this->titles->count([]);
            $pages = max(1, (int) ceil($total / TitleRepository::PAGE_SIZE));
            $page = new TitlePage(items: $items, total: $total, page: 1, pages: $pages);
        } else {
            $page = $this->titles->findPage($filter, $locale);
        }

        return $this->render('title/index.html.twig', [
            'titles' => $page->items,
            'total' => $page->total,
            'page' => $page->page,
            'pages' => $page->pages,
            'filter' => $filter,
            'genres' => $this->genres->findWithTitles(),
            'collections' => $this->collections->findWithTitles(),
        ]);
    }

    #[Route('/title/{id}', name: 'app_title_show', requirements: ['id' => '\d+'])]
    public function show(Title $title, Request $request): Response
    {
        $locale = $request->getLocale();
        $translation = 'en' === $locale
            ? null
            : $this->translations->findOneBy([
                'title' => $title,
                'locale' => $locale,
            ]);

        return $this->render('title/show.html.twig', [
            'title' => $title,
            'name' => $translation?->getName() ?? $title->getName(),
            'overview' => $translation?->getOverview() ?? $title->getOverview(),
            'cast' => $this->credits->findCastByTitle($title),
            'crew' => $this->credits->findCrewByTitle($title),
            'similar' => $this->titles->findSimilar($title, $locale),
        ]);
    }
}
