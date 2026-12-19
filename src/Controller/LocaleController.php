<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class LocaleController extends AbstractController
{
    #[Route('/locale/{_locale}', name: 'app_locale', requirements: ['_locale' => 'en|fr'])]
    public function switch(string $_locale, Request $request): RedirectResponse
    {
        $response = $this->redirectToRoute('app_home');
        $response->headers->setCookie(new Cookie(
            '_locale',
            $_locale,
            time() + 31536000,
            '/',
            null,
            false,
            false,
        ));

        return $response;
    }
}
