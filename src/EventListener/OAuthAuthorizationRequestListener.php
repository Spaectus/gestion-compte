<?php

namespace App\EventListener;

use App\Entity\Client;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use League\Bundle\OAuth2ServerBundle\Event\AuthorizationRequestResolveEvent;
use League\Bundle\OAuth2ServerBundle\OAuth2Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

/**
 * The authorization page (GET /oauth/v2/auth) of the authorization code flow:
 * the member is asked once whether a service may use their account, and the
 * answer is remembered for this client.
 *
 * A client that asks for a scope it does not have (Client::allowsScope()) is
 * told so through its redirection URI, as RFC 6749 (4.1.2.1 and 4.2.2.1)
 * wants: the consent of a member is to a client, not to a scope, so accepting
 * the page never gives the scope.
 */
#[AsEventListener(event: OAuth2Events::AUTHORIZATION_REQUEST_RESOLVE)]
class OAuthAuthorizationRequestListener
{
    public const CSRF_TOKEN_ID = 'oauth_authorize';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
        private readonly Environment $twig,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {}

    public function __invoke(AuthorizationRequestResolveEvent $event): void
    {
        $client = $event->getClient();
        $user = $event->getUser();
        $request = $this->requestStack->getCurrentRequest();
        if (!$client instanceof Client || !$user instanceof User || null === $request) {
            $event->resolveAuthorization(AuthorizationRequestResolveEvent::AUTHORIZATION_DENIED);

            return;
        }

        $scopes = array_map('strval', $event->getScopes());
        $scopeAllowed = $client->allowsScope(implode(' ', $scopes));

        if ($user->isAuthorizedClient($client)) {
            $event->resolveAuthorization(AuthorizationRequestResolveEvent::AUTHORIZATION_APPROVED);
            if (!$scopeAllowed) {
                $event->setResponse($this->refusalOfTheScope($event, $client));
            }

            return;
        }

        if ($request->isMethod(Request::METHOD_POST)) {
            if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(self::CSRF_TOKEN_ID, (string) $request->request->get('_token')))) {
                $event->resolveAuthorization(AuthorizationRequestResolveEvent::AUTHORIZATION_DENIED);

                return;
            }
            $accepted = $request->request->has('accepted');
            if ($accepted && !$scopeAllowed) {
                // what the member agreed to is a client, not a scope it has no right to: nothing is remembered
                $event->setResponse($this->refusalOfTheScope($event, $client));

                return;
            }
            if ($accepted) {
                $user->addClient($client);
                $this->entityManager->flush();
            }
            $event->resolveAuthorization($accepted);

            return;
        }

        $event->setResponse(new Response($this->twig->render('oauth/authorize.html.twig', [
            'client' => $client,
            'scopes' => $scopes,
            'csrf_token_id' => self::CSRF_TOKEN_ID,
        ])));
    }

    private function refusalOfTheScope(AuthorizationRequestResolveEvent $event, Client $client): RedirectResponse
    {
        $redirectUri = $event->getRedirectUri() ?? (string) ($client->getRedirectUris()[0] ?? '');
        $parameters = ['error' => 'invalid_scope', 'error_description' => 'This client is not allowed to ask for this scope.'];
        if (null !== $event->getState()) {
            $parameters['state'] = $event->getState();
        }

        // The implicit flow answers in the fragment of the URI, the others in its query
        $inFragment = 'implicit' === $event->getGrantTypeId();
        $separator = $inFragment ? '#' : (str_contains($redirectUri, '?') ? '&' : '?');

        return new RedirectResponse($redirectUri . $separator . http_build_query($parameters));
    }
}
