<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

final class LocaleSubscriberListener
{
    private const array LOCALES = ['en', 'fr'];

    #[AsEventListener(priority: 32)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $locale = $event->getRequest()->cookies->get('_locale');

        if (\is_string($locale) && \in_array($locale, self::LOCALES, true)) {
            $event->getRequest()->setLocale($locale);
        }
    }
}
