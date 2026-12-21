<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * After the logout of the application, goes on to /oauth/logout, which also
 * ends the session of the OpenID Connect provider when there is one.
 */
#[AsEventListener(event: LogoutEvent::class)]
class OidcLogoutListener
{
    public function __invoke(LogoutEvent $event): void
    {
        $event->setResponse(new RedirectResponse('/oauth/logout'));
    }
}
