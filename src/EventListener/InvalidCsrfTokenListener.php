<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;

/**
 * A missing or invalid CSRF token (#[IsCsrfTokenValid]) is an authentication
 * exception for Symfony, which sends the visitor to the login page. Here the
 * visitor is logged in and the request is refused: the answer is 403.
 *
 * The listener runs before the one of the firewall (priority 1), and the new
 * exception keeps no link to the old one, as the firewall looks through the
 * whole chain of previous exceptions.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 8)]
class InvalidCsrfTokenListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if ($event->getThrowable() instanceof InvalidCsrfTokenException) {
            $event->setThrowable(new AccessDeniedHttpException('Invalid CSRF token.'));
        }
    }
}
