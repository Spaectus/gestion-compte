<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Client;
use App\Entity\Formation;
use App\Entity\Service;
use App\Entity\SocialNetwork;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\OAuthTokens;
use App\Tests\Support\ShiftScenarios;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The "Supprimer" button of the edit pages of the super administrator: a form
 * that sends DELETE (through the _method field) with a CSRF token.
 *
 * @internal
 */
class AdminDeleteButtonsTest extends FunctionalTestCase
{
    use OAuthTokens;
    use ShiftScenarios;

    public function testDeletingAServiceWithAValidToken(): void
    {
        $client = static::createClient();
        $service = $this->aService();
        $id = $service->getId();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/services/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'service_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/services/'));
        $this->assertSame(['Le service a bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Service::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAServiceWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $service = $this->aService();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/services/' . $service->getId(), ['_method' => 'DELETE'] + (null === $token ? [] : ['_token' => $token]));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Service::class)->find($service->getId()));
    }

    public function testTheEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $service = $this->aService();
        $id = $service->getId();
        static::logIn($client, $this->aSuperAdmin());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/services/' . $id . '/edit');

        $this->assertDeleteForm($crawler, '/services/' . $id);
    }

    public function testDeletingAClientWithAValidToken(): void
    {
        $client = static::createClient();
        $oauthClient = static::anOauthClient();
        $id = $oauthClient->getIdentifier();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/admin/clients/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'client_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/clients/'));
        $this->assertSame(['Le client a bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Client::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAClientWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $oauthClient = static::anOauthClient();
        $id = $oauthClient->getIdentifier();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/admin/clients/' . $id, ['_method' => 'DELETE'] + (null === $token ? [] : ['_token' => $token]));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Client::class)->find($id));
    }

    public function testTheClientEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $oauthClient = static::anOauthClient();
        $id = $oauthClient->getIdentifier();
        static::logIn($client, $this->aSuperAdmin());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/clients/' . $id . '/edit');

        $this->assertDeleteForm($crawler, '/admin/clients/' . $id);
    }

    public function testDeletingAFormationWithAValidToken(): void
    {
        $client = static::createClient();
        $entity = $this->aFormation();
        $id = $entity->getId();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/admin/formations/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'formation_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/formations/'));
        $this->assertSame(['La formation a bien été supprimée !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Formation::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAFormationWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $entity = $this->aFormation();
        $id = $entity->getId();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/admin/formations/' . $id, ['_method' => 'DELETE'] + (null === $token ? [] : ['_token' => $token]));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Formation::class)->find($id));
    }

    public function testTheAFormationEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $entity = $this->aFormation();
        $id = $entity->getId();
        static::logIn($client, $this->aSuperAdmin());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/formations/' . $id . '/edit');

        $this->assertDeleteForm($crawler, '/admin/formations/' . $id);
    }

    public function testDeletingASocialNetworkWithAValidToken(): void
    {
        $client = static::createClient();
        $entity = $this->aSocialNetwork();
        $id = $entity->getId();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/admin/socialnetworks/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_socialnetwork_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/socialnetworks/'));
        $this->assertSame(['Le réseau social a bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(SocialNetwork::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingASocialNetworkWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $entity = $this->aSocialNetwork();
        $id = $entity->getId();
        static::logIn($client, $this->aSuperAdmin());

        $client->request('POST', '/admin/socialnetworks/' . $id, ['_method' => 'DELETE'] + (null === $token ? [] : ['_token' => $token]));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(SocialNetwork::class)->find($id));
    }

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    public function testTheASocialNetworkEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $entity = $this->aSocialNetwork();
        $id = $entity->getId();
        static::logIn($client, $this->aSuperAdmin());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/socialnetworks/edit/' . $id);

        $this->assertDeleteForm($crawler, '/admin/socialnetworks/' . $id);
    }

    private function assertDeleteForm(Crawler $crawler, string $action): void
    {
        $form = $crawler->filterXPath(sprintf('//form[@method="post" and @action="%s"]', $action));
        $this->assertCount(1, $form);
        $this->assertSame('DELETE', $form->filterXPath('.//input[@name="_method"]')->attr('value'));
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
    }

    private function aFormation(): Formation
    {
        $formation = new Formation();
        $formation->setName('A formation');
        $formation->setDescription('What it is');

        return static::persist($formation);
    }

    private function aSocialNetwork(): SocialNetwork
    {
        $socialNetwork = new SocialNetwork();
        $socialNetwork->setName('A network');
        $socialNetwork->setDescription('What it is');
        $socialNetwork->setUrl('https://network.example.test');
        $socialNetwork->setDisplayedFooter(false);

        return static::persist($socialNetwork);
    }

    private function aSuperAdmin(): User
    {
        return static::persist(UserBuilder::aUser()->withRoles('ROLE_SUPER_ADMIN')->build());
    }

    private function aService(): Service
    {
        $service = new Service();
        $service->setName('A service');
        $service->setDescription('What it does');
        $service->setIcon('icon');
        $service->setSlug('a-service-' . uniqid());
        $service->setUrl('https://service.example.test');

        return static::persist($service);
    }
}
