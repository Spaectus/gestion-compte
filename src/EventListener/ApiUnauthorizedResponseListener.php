<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * The 401 of the API is documented in the format of the OAuth2 server
 * ({"error": "...", "error_description": "..."}, doc/api.md), as FOSOAuthServerBundle
 * answered it. The authenticator of league/oauth2-server-bundle answers a text, with
 * the same status and the same WWW-Authenticate header: this gives it the documented body.
 */
#[AsEventListener(event: KernelEvents::RESPONSE, priority: -10)]
class ApiUnauthorizedResponseListener
{
    public function __invoke(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (!$event->isMainRequest()
            || Response::HTTP_UNAUTHORIZED !== $response->getStatusCode()
            || !str_starts_with($event->getRequest()->getPathInfo(), '/api/')
            || $response instanceof JsonResponse
        ) {
            return;
        }

        $headers = ['WWW-Authenticate' => $response->headers->get('WWW-Authenticate', 'Bearer')];
        $event->setResponse(new JsonResponse([
            'error' => 'invalid_token',
            'error_description' => (string) $response->getContent() ?: 'The access token is missing or invalid.',
        ], Response::HTTP_UNAUTHORIZED, $headers));
    }
}
