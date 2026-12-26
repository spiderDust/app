<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\TitleListItem;
use App\Repository\TitleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class SearchSuggestController extends AbstractController
{
    #[Route('/search/suggest', name: 'app_search_suggest', methods: ['GET'])]
    public function __invoke(Request $request, TitleRepository $titles): JsonResponse
    {
        $raw = $request->query->get('q', '');
        $q = trim($raw);
        if (mb_strlen($q) < 2) {
            return $this->json([]);
        }

        $suggestions = array_map(static fn (TitleListItem $item): array => [
            'id' => $item->id,
            'name' => $item->name,
            'year' => $item->getYear(),
            'url' => '/title/'.$item->id,
        ], $titles->suggest($q, $request->getLocale()));

        return $this->json($suggestions);
    }
}
