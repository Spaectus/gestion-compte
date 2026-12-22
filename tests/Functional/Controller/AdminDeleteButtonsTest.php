<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Client;
use App\Entity\Service;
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

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    private function assertDeleteForm(Crawler $crawler, string $action): void
    {
        $form = $crawler->filterXPath(sprintf('//form[@method="post" and @action="%s"]', $action));
        $this->assertCount(1, $form);
        $this->assertSame('DELETE', $form->filterXPath('.//input[@name="_method"]')->attr('value'));
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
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
