<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Client;
use App\Entity\Service;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\OAuthTokens;
use App\Tests\Support\ShiftScenarios;

/**
 * A member withdraws the access of a service (an OAuth client) to the account:
 * a POST request protected by a CSRF token.
 *
 * @internal
 */
class UserClientRemoveTest extends FunctionalTestCase
{
    use OAuthTokens;
    use ShiftScenarios;

    public function testAValidTokenRevokesTheAccessOfTheClient(): void
    {
        $client = static::createClient();
        [$user, $oauthClient] = $this->aUserAuthorizing();
        static::logIn($client, $user);

        $client->request('POST', $this->url($user, $oauthClient), ['_token' => static::csrfToken($client, 'user_client_remove')]);

        $this->assertTrue($client->getResponse()->isRedirect('/profile/'));
        $this->assertSame(['Le service a bien été supprimé de votre compte'], static::flashes($client)['success'] ?? []);
        $this->assertCount(0, static::reloaded($user)->getClients());
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        [$user, $oauthClient] = $this->aUserAuthorizing();
        static::logIn($client, $user);

        $client->request('POST', $this->url($user, $oauthClient), null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertCount(1, static::reloaded($user)->getClients());
    }

    public function testAGetRequestIsNotAllowed(): void
    {
        $client = static::createClient();
        [$user, $oauthClient] = $this->aUserAuthorizing();
        static::logIn($client, $user);

        $client->request('GET', $this->url($user, $oauthClient));

        $this->assertSame(405, $client->getResponse()->getStatusCode());
        $this->assertCount(1, static::reloaded($user)->getClients());
    }

    public function testTheProfileOffersTheRevocationAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        [$user, $oauthClient] = $this->aUserAuthorizing();
        $url = $this->url($user, $oauthClient);
        static::logIn($client, $user);
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/profile/');

        $form = $crawler->filterXPath(sprintf('//form[@method="post" and @action="%s"]', $url));
        $this->assertCount(1, $form);
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
    }

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    private function url(User $user, Client $oauthClient): string
    {
        return sprintf('/user/%s/remove_client/%s', $user->getUsername(), $oauthClient->getIdentifier());
    }

    /**
     * @return array{User, Client}
     */
    private function aUserAuthorizing(): array
    {
        $service = new Service();
        $service->setName('A service');
        $service->setDescription('What it does');
        $service->setIcon('icon');
        $service->setSlug('a-service-' . uniqid());
        $service->setUrl('https://service.example.test');
        static::persist($service);

        $oauthClient = static::anOauthClient();
        $oauthClient->setService($service);

        $user = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary()->getUser();
        $user->addClient($oauthClient);
        static::persist($oauthClient, $user);

        return [$user, $oauthClient];
    }
}
