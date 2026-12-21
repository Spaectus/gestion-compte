<?php

namespace App\Tests\Functional\Security;

use App\Entity\Client;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\OAuthTokens;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * The flows of the OAuth2 server (league/oauth2-server-bundle) that the tools
 * of the cooperative use, from the request of the token to the call of the
 * API: the password grant, client_credentials (a service account), the
 * authorization code with its consent page, the refresh token, and what the
 * API answers to a token that is expired, revoked or short of scope.
 *
 * What a client may ask for is OauthClientScopesTest, the scopes of the
 * routes are ApiScopeTest.
 *
 * @internal
 */
class OauthServerFlowTest extends FunctionalTestCase
{
    use OAuthTokens;

    private const CALLBACK = 'https://tool.example.test/callback';

    public function testTheMemberOfAToolGetsATokenAndARefreshTokenFromThePasswordGrant(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['password', 'refresh_token'], ['api_me_read']);
        $member = $this->aUser('ROLE_USER');

        $client->request('POST', '/oauth/v2/token', $this->passwordGrant($tool, $member) + ['scope' => 'api_me_read']);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $body = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Bearer', $body['token_type']);
        $this->assertSame('api_me_read', $body['scope']);
        $this->assertGreaterThan(0, $body['expires_in']);
        $this->assertNotEmpty($body['refresh_token']);
        $this->assertNotSame(401, $this->callTheApi($client, $body['access_token'], '/api/v1/me'));
    }

    public function testAServiceAccountGetsATokenFromTheClientCredentialsGrantAndTheApiRefusesItAsAnonymous(): void
    {
        $client = static::createClient();
        $service = static::anOauthClient(['client_credentials'], ['api_shifts_read']);

        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $service->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
        ]);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $body = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('api_shifts_read', $body['scope']);
        $this->assertArrayNotHasKey('refresh_token', $body);
        // a token that belongs to no member opens nothing: 401, as for a missing token
        $this->assertSame(401, $this->callTheApi($client, $body['access_token'], '/api/v1/shifts?from=2031-03-10&to=2031-03-10'));
    }

    public function testAWrongClientSecretGetsNoToken(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['password']);

        $client->request('POST', '/oauth/v2/token', ['client_secret' => 'not-the-secret'] + $this->passwordGrant($tool, $this->aUser('ROLE_USER')));

        $this->assertSame(401, $client->getResponse()->getStatusCode());
        $this->assertSame('invalid_client', json_decode($client->getResponse()->getContent(), true)['error']);
    }

    public function testAGrantTheClientDoesNotHaveIsRefused(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['authorization_code']);

        $client->request('POST', '/oauth/v2/token', $this->passwordGrant($tool, $this->aUser('ROLE_USER')));

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $this->assertSame('unauthorized_client', json_decode($client->getResponse()->getContent(), true)['error']);
    }

    public function testARefreshTokenGivesANewTokenAndCannotBeUsedTwice(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['password', 'refresh_token'], ['api_me_read']);
        $client->request('POST', '/oauth/v2/token', $this->passwordGrant($tool, $this->aUser('ROLE_USER')) + ['scope' => 'api_me_read']);
        $first = json_decode($client->getResponse()->getContent(), true);
        $refresh = [
            'grant_type' => 'refresh_token',
            'client_id' => $tool->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
            'refresh_token' => $first['refresh_token'],
        ];

        $client->request('POST', '/oauth/v2/token', $refresh);
        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $second = json_decode($client->getResponse()->getContent(), true);
        $this->assertNotSame($first['access_token'], $second['access_token']);
        $this->assertSame('api_me_read', $second['scope']);
        $this->assertNotSame(401, $this->callTheApi($client, $second['access_token'], '/api/v1/me'));

        $client->request('POST', '/oauth/v2/token', $refresh);
        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $this->assertSame('invalid_grant', json_decode($client->getResponse()->getContent(), true)['error']);
    }

    public function testAnAnonymousVisitorIsAskedToLogInBeforeTheConsentPage(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['authorization_code'], ['api_me_read'], self::CALLBACK);

        $this->askToAuthorize($client, $tool);

        $this->assertTrue($client->getResponse()->isRedirect('http://localhost/login'), (string) $client->getResponse()->headers->get('Location'));
    }

    /**
     * The member who accepts the consent page is sent back with a code, which
     * the tool exchanges for a token; the second time, the page is not shown.
     */
    public function testAMemberWhoAcceptsTheConsentPageGivesTheToolACodeForAToken(): void
    {
        static::createClient();
        $tool = static::anOauthClient(['authorization_code'], ['api_me_read'], self::CALLBACK);
        $member = $this->aUser('ROLE_USER');
        $client = static::createAuthenticatedClient($member);

        $this->askToAuthorize($client, $tool);
        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $this->assertStringContainsString('api_me_read', (string) $client->getResponse()->getContent());
        $client->submit($client->getCrawler()->selectButton('Accepter')->form());

        $location = (string) $client->getResponse()->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK . '?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('state-1', $query['state']);
        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $tool->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
            'redirect_uri' => self::CALLBACK,
            'code' => $query['code'],
        ]);
        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $token = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('api_me_read', $token['scope']);

        static::entityManager()->clear();
        $this->assertTrue(static::entityManager()->getRepository(User::class)->find($member->getId())->isAuthorizedClient(static::entityManager()->getRepository(Client::class)->find($tool->getIdentifier())));
        $this->askToAuthorize($client, $tool);
        $this->assertStringStartsWith(self::CALLBACK . '?code=', (string) $client->getResponse()->headers->get('Location'));
    }

    public function testAMemberWhoRefusesTheConsentPageSendsTheToolAnAccessDenied(): void
    {
        static::createClient();
        $tool = static::anOauthClient(['authorization_code'], ['api_me_read'], self::CALLBACK);
        $member = $this->aUser('ROLE_USER');
        $client = static::createAuthenticatedClient($member);

        $this->askToAuthorize($client, $tool);
        $client->submit($client->getCrawler()->selectButton('Refuser')->form());

        $location = (string) $client->getResponse()->headers->get('Location');
        $this->assertStringStartsWith(self::CALLBACK . '?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('access_denied', $query['error']);
        $this->assertArrayNotHasKey('code', $query);
        static::entityManager()->clear();
        $this->assertFalse(static::entityManager()->getRepository(User::class)->find($member->getId())->isAuthorizedClient(static::entityManager()->getRepository(Client::class)->find($tool->getIdentifier())));
    }

    public function testTheConsentPageRefusesAnAnswerWithoutItsCsrfToken(): void
    {
        static::createClient();
        $tool = static::anOauthClient(['authorization_code'], ['api_me_read'], self::CALLBACK);
        $member = $this->aUser('ROLE_USER');
        $client = static::createAuthenticatedClient($member);

        $client->request('POST', '/oauth/v2/auth?' . http_build_query($this->authorizationQuery($tool)), ['accepted' => 'Accepter', '_token' => 'forged']);

        $this->assertStringNotContainsString('code=', (string) $client->getResponse()->headers->get('Location'));
        static::entityManager()->clear();
        $this->assertFalse(static::entityManager()->getRepository(User::class)->find($member->getId())->isAuthorizedClient(static::entityManager()->getRepository(Client::class)->find($tool->getIdentifier())));
    }

    public function testTheApiAnswersWithTheSameFailureToAnExpiredAndToARevokedToken(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['password'], ['api_me_read']);
        $member = $this->aUser('ROLE_USER');

        $this->assertNotSame(401, $this->callTheApi($client, static::bearerTokenFor($member, 'api_me_read', $tool), '/api/v1/me'), 'the control: the same token, valid');
        $this->assertSame(401, $this->callTheApi($client, static::bearerTokenFor($member, 'api_me_read', $tool, -60), '/api/v1/me'), 'expired');
        $this->assertSame(401, $this->callTheApi($client, static::bearerTokenFor($member, 'api_me_read', $tool, 3600, true), '/api/v1/me'), 'revoked');
        $this->assertSame(401, $this->callTheApi($client, 'not.a.token', '/api/v1/me'), 'garbage');
    }

    public function testTheApiRefusesATokenShortOfTheScopeOfTheRoute(): void
    {
        $client = static::createClient();
        $tool = static::anOauthClient(['password'], ['api_me_read', 'api_shifts_read']);
        $manager = $this->aUser('ROLE_SHIFT_MANAGER');

        $status = $this->callTheApi($client, static::bearerTokenFor($manager, 'api_me_read', $tool), '/api/v1/shifts?from=2031-03-10&to=2031-03-10');

        $this->assertSame(403, $status);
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

    /**
     * @return array<string, string>
     */
    private function authorizationQuery(Client $oauthClient): array
    {
        return [
            'client_id' => $oauthClient->getIdentifier(),
            'response_type' => 'code',
            'redirect_uri' => self::CALLBACK,
            'scope' => 'api_me_read',
            'state' => 'state-1',
        ];
    }

    private function askToAuthorize(KernelBrowser $client, Client $oauthClient): void
    {
        $client->request('GET', '/oauth/v2/auth', $this->authorizationQuery($oauthClient));
    }

    private function callTheApi(KernelBrowser $client, string $token, string $path): int
    {
        $client->request('GET', $path, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);

        return $client->getResponse()->getStatusCode();
    }
}
