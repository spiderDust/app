<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cache\CacheKeys;
use App\Entity\Title;
use App\Repository\CreditRepository;
use App\Repository\TitleRepository;
use App\Repository\TitleTranslationRepository;
use Psr\Cache\InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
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
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    #[Route('/', name: 'app_home')]
    #[Cache(maxage: 300, smaxage: 300, public: true)]
    public function index(Request $request): Response
    {
        $locale = $request->getLocale();
        $titles = $this->cache->get(CacheKeys::titleList($locale), function (ItemInterface $item) use ($locale): array {
            $item->expiresAfter(300);

            return $this->titles->getTitles($locale);
        });

        return $this->render('title/index.html.twig', [
            'titles' => $titles,
        ]);
    }

    #[Route('/title/{id}', name: 'app_title_show', requirements: ['id' => '\d+'])]
    public function show(Title $title, Request $request): Response
    {
        if ($title->isDeleted()) {
            throw $this->createNotFoundException('Title not found.');
        }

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
        ]);
    }
}
