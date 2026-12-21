<?php

namespace App\EventListener;

use App\Entity\Client;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * A request for a token that names no scope gets the scopes of its client (not
 * the one scope the server gives by default, nor all the scopes it knows):
 * what the tools that never ask for a scope have always been given.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 100)]
class OAuthDefaultScopeListener
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->isMethod(Request::METHOD_POST) || '/oauth/v2/token' !== $request->getPathInfo()) {
            return;
        }
        // the refresh token and authorization code grants keep the scopes already granted
        if (!in_array($request->request->get('grant_type'), ['password', 'client_credentials'], true) || '' !== trim((string) $request->request->get('scope', ''))) {
            return;
        }

        $clientId = $request->request->get('client_id', $request->getUser());
        $client = is_string($clientId) && '' !== $clientId ? $this->entityManager->getRepository(Client::class)->find($clientId) : null;
        if ($client instanceof Client) {
            $request->request->set('scope', implode(' ', $client->getAllowedScopes()));
        }
    }
}
