<?php

namespace App\Tests\Functional\Security;

use App\Entity\Client;
use App\Entity\Service;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\OAuthTokens;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * A client only gets the scopes it has been given (Client::getAllowedScopes()).
 *
 * The consent of a member is to a client, not to a scope: a service a shift
 * manager once allowed to log them in must not get, by asking for it, a token
 * that reads the shifts.
 *
 * @internal
 */
class OauthClientScopesTest extends FunctionalTestCase
{
    use OAuthTokens;

    private const CALLBACK = 'https://service.example.test/callback';
    private const DAY = '2031-03-10';
    private const STATE = 'af0ifjsldkj';

    public function testAClientApprovedForTheLoginIsRefusedTheScopeOfTheApi(): void
    {
        static::createClient();
        $wiki = static::anOauthClient(['authorization_code'], null, self::CALLBACK);
        $manager = $this->aShiftManagerWhoApproved($wiki);
        $client = static::createAuthenticatedClient($manager);

        $this->askToAuthorize($client, $wiki, 'api_shifts_read');

        $this->assertTheClientIsToldOfTheRefusal($client, PHP_URL_QUERY);
        $this->assertNothingWasIssuedTo($wiki);
    }

    public function testTheRefusalHoldsWhenTheApiScopeComesWithTheLoginScope(): void
    {
        static::createClient();
        $wiki = static::anOauthClient(['authorization_code'], null, self::CALLBACK);
        $client = static::createAuthenticatedClient($this->aShiftManagerWhoApproved($wiki));

        $this->askToAuthorize($client, $wiki, 'oauth_login api_shifts_read');

        $this->assertTheClientIsToldOfTheRefusal($client, PHP_URL_QUERY);
        $this->assertNothingWasIssuedTo($wiki);
    }

    /**
     * The implicit flow gives the token straight away, with no code, and
     * answers in the fragment of the redirection URI: so does its refusal.
     */
    public function testTheImplicitFlowIsRefusedTheSameWay(): void
    {
        static::createClient();
        $wiki = static::anOauthClient(['implicit'], null, self::CALLBACK);
        $client = static::createAuthenticatedClient($this->aShiftManagerWhoApproved($wiki));

        $this->askToAuthorize($client, $wiki, 'api_shifts_read', 'token');

        $this->assertTheClientIsToldOfTheRefusal($client, PHP_URL_FRAGMENT);
        $this->assertNull(parse_url((string) $client->getResponse()->headers->get('Location'), PHP_URL_QUERY));
        $this->assertNothingWasIssuedTo($wiki);
    }

    /**
     * A member who has not allowed the client yet is shown the consent page:
     * accepting it gives the client the refusal, not the scope.
     */
    public function testTheConsentOfAMemberDoesNotGiveTheScopeEither(): void
    {
        static::createClient();
        $wiki = static::anOauthClient(['authorization_code'], null, self::CALLBACK);
        $client = static::createAuthenticatedClient($this->aUser('ROLE_SHIFT_MANAGER'));

        $this->askToAuthorize($client, $wiki, 'api_shifts_read');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $client->submit($client->getCrawler()->selectButton('Accepter')->form());

        $this->assertTheClientIsToldOfTheRefusal($client, PHP_URL_QUERY);
        $this->assertNothingWasIssuedTo($wiki);
    }

    /**
     * The refusal is only sent to a redirection URI of the client: a request
     * that names another one is answered on the spot, never redirected.
     */
    public function testARefusalIsNeverRedirectedToAnUriThatIsNotOfTheClient(): void
    {
        static::createClient();
        $wiki = static::anOauthClient(['authorization_code'], null, self::CALLBACK);
        $client = static::createAuthenticatedClient($this->aShiftManagerWhoApproved($wiki));

        $client->request('GET', '/oauth/v2/auth', [
            'client_id' => $wiki->getIdentifier(),
            'response_type' => 'code',
            'redirect_uri' => 'https://elsewhere.example.test/callback',
            'scope' => 'api_shifts_read',
            'state' => self::STATE,
        ]);

        // the server answers invalid_client (401) for a URI that is not the client's
        $this->assertSame(401, $client->getResponse()->getStatusCode());
        $this->assertFalse($client->getResponse()->headers->has('Location'));
        $this->assertNothingWasIssuedTo($wiki);
    }

    /**
     * What these services do today keeps working.
     */
    public function testAClientApprovedForTheLoginStillLogsTheMemberIn(): void
    {
        static::createClient();
        $wiki = static::anOauthClient(['authorization_code'], null, self::CALLBACK);
        $client = static::createAuthenticatedClient($this->aShiftManagerWhoApproved($wiki));

        $this->askToAuthorize($client, $wiki, 'oauth_login');
        $token = $this->tokenOfTheCode($client, $wiki);

        $this->assertSame('oauth_login', $token['scope']);
        $this->assertSame(403, $this->readTheShifts($client, $token['access_token']));
    }

    public function testTheClientMadeForTheToolGetsTheScopeOfTheApi(): void
    {
        static::createClient();
        $tool = static::anOauthClient(['authorization_code'], ['api_shifts_read'], self::CALLBACK);
        $client = static::createAuthenticatedClient($this->aShiftManagerWhoApproved($tool));

        $this->askToAuthorize($client, $tool, 'api_shifts_read');
        $token = $this->tokenOfTheCode($client, $tool);

        $this->assertSame('api_shifts_read', $token['scope']);
        $this->assertSame(200, $this->readTheShifts($client, $token['access_token']));
    }

    public function testThePasswordGrantIsRefusedAScopeTheClientDoesNotHave(): void
    {
        $client = static::createClient();
        $wiki = static::anOauthClient(['password']);
        $manager = $this->aUser('ROLE_SHIFT_MANAGER');

        $client->request('POST', '/oauth/v2/token', $this->passwordGrant($wiki, $manager) + ['scope' => 'api_shifts_read']);

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $this->assertSame('invalid_scope', json_decode($client->getResponse()->getContent(), true)['error']);
        $this->assertNothingWasIssuedTo($wiki);
    }

    /**
     * A request that names no scope gets the scopes of its client, not all
     * the scopes the server knows.
     *
     * @dataProvider clientsAndTheScopeOfARequestWithoutScope
     *
     * @param null|string[] $allowedScopes
     */
    public function testARequestWithoutScopeGetsTheScopesOfItsClient(?array $allowedScopes, string $scope, int $status): void
    {
        $client = static::createClient();
        $oauthClient = static::anOauthClient(['password'], $allowedScopes);
        $manager = $this->aUser('ROLE_SHIFT_MANAGER');

        $client->request('POST', '/oauth/v2/token', $this->passwordGrant($oauthClient, $manager));
        $token = json_decode($client->getResponse()->getContent(), true);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $this->assertSame($scope, $token['scope']);
        $this->assertSame($status, $this->readTheShifts($client, $token['access_token']));
    }

    public function clientsAndTheScopeOfARequestWithoutScope(): array
    {
        return [
            'a client without list' => [null, 'oauth_login', 403],
            'the client of a tool' => [['api_shifts_read'], 'api_shifts_read', 200],
        ];
    }

    public function testAClientCredentialsRequestWithoutScopeGetsTheScopesOfItsClient(): void
    {
        $client = static::createClient();
        $wiki = static::anOauthClient(['client_credentials']);

        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $wiki->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
        ]);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertSame('oauth_login', json_decode($client->getResponse()->getContent(), true)['scope']);
    }

    /**
     * A refresh token issued before the scope was taken away from the client
     * no longer renews the access.
     */
    public function testARefreshTokenDoesNotOutliveTheScopeOfItsClient(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['password', 'refresh_token'], ['api_shifts_read']);
        $manager = $this->aUser('ROLE_SHIFT_MANAGER');
        $client->request('POST', '/oauth/v2/token', $this->passwordGrant($tool, $manager));
        $refreshToken = json_decode($client->getResponse()->getContent(), true)['refresh_token'];

        $em = static::entityManager();
        $stored = $em->getRepository(Client::class)->find($tool->getIdentifier());
        $stored->setAllowedScopes([]);
        $em->flush();
        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $tool->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
            'refresh_token' => $refreshToken,
        ]);

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $this->assertSame('invalid_scope', json_decode($client->getResponse()->getContent(), true)['error']);
    }

    public function testAnAdminGivesAClientItsScopes(): void
    {
        static::createClient();
        $service = (new Service())->setName('Outil des créneaux')->setDescription('Un outil')->setIcon('build')->setSlug('outil-creneaux')->setPublic(false);
        static::persist($service);
        $tool = static::anOauthClient(['password']);
        $client = static::createAuthenticatedClient($this->aUser('ROLE_SUPER_ADMIN'));

        $crawler = $client->request('GET', '/admin/clients/' . $tool->getIdentifier() . '/edit');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $form = $crawler->filterXPath('//form[@name="client"]')->form();
        $this->assertSame(['oauth_login'], $form['client[scopes]']->getValue());
        $form['client[scopes]']->setValue(['api_shifts_read']);
        $form['client[service]']->setValue((string) $service->getId());
        $client->submit($form);

        $this->assertSame(302, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        static::entityManager()->clear();
        $this->assertSame(['api_shifts_read'], static::entityManager()->getRepository(Client::class)->find($tool->getIdentifier())->getAllowedScopes());
    }

    private function aUser(string $role): User
    {
        return static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->withUser(UserBuilder::aUser()->withRoles($role)))
                ->build()
        )->getMainBeneficiary()->getUser();
    }

    /**
     * A shift manager who already gave their consent to the client: the
     * authorization page asks them nothing more.
     */
    private function aShiftManagerWhoApproved(Client $oauthClient): User
    {
        $manager = $this->aUser('ROLE_SHIFT_MANAGER');
        $manager->addClient($oauthClient);
        static::persist($manager);

        return $manager;
    }

    private function askToAuthorize(KernelBrowser $client, Client $oauthClient, string $scope, string $responseType = 'code'): void
    {
        $client->request('GET', '/oauth/v2/auth', [
            'client_id' => $oauthClient->getIdentifier(),
            'response_type' => $responseType,
            'redirect_uri' => self::CALLBACK,
            'scope' => $scope,
            'state' => self::STATE,
        ]);
    }

    /**
     * Exchanges the code of the redirection to the client for a token.
     *
     * @return array<string, mixed>
     */
    private function tokenOfTheCode(KernelBrowser $client, Client $oauthClient): array
    {
        $this->assertSame(302, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        parse_str((string) parse_url((string) $client->getResponse()->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('code', $query);

        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $oauthClient->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
            'redirect_uri' => self::CALLBACK,
            'code' => $query['code'],
        ]);
        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());

        return json_decode($client->getResponse()->getContent(), true);
    }

    /**
     * @return array<string, string>
     */
    private function passwordGrant(Client $oauthClient, User $user): array
    {
        return [
            'grant_type' => 'password',
            'client_id' => $oauthClient->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
            'username' => $user->getUsername(),
            'password' => 'password',
        ];
    }

    private function readTheShifts(KernelBrowser $client, string $token): int
    {
        $client->request('GET', '/api/v1/shifts', ['from' => self::DAY, 'to' => self::DAY], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);

        return $client->getResponse()->getStatusCode();
    }

    /**
     * The member is sent back to the redirection URI of the client with the
     * error and the state of the request, in the query or in the fragment.
     *
     * @param int $component PHP_URL_QUERY or PHP_URL_FRAGMENT
     */
    private function assertTheClientIsToldOfTheRefusal(KernelBrowser $client, int $component): void
    {
        $this->assertSame(302, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $location = (string) $client->getResponse()->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK, $location);
        parse_str((string) parse_url($location, $component), $answer);
        $this->assertSame('invalid_scope', $answer['error'] ?? null, $location);
        $this->assertSame(self::STATE, $answer['state'] ?? null, $location);
        $this->assertArrayNotHasKey('code', $answer);
        $this->assertArrayNotHasKey('access_token', $answer);
    }

    private function assertNothingWasIssuedTo(Client $oauthClient): void
    {
        $connection = static::entityManager()->getConnection();
        $this->assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM oauth2_authorization_code WHERE client = ?', [$oauthClient->getIdentifier()]), 'authorization codes');
        $this->assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM oauth2_access_token WHERE client = ?', [$oauthClient->getIdentifier()]), 'access tokens');
        $this->assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM oauth2_refresh_token r INNER JOIN oauth2_access_token a ON a.identifier = r.access_token WHERE a.client = ?', [$oauthClient->getIdentifier()]), 'refresh tokens');
    }
}
