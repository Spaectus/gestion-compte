<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Beneficiary;
use App\Entity\Event;
use App\Entity\Proxy;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\ShiftScenarios;

/**
 * @internal
 */
class EventProxyTakeTest extends FunctionalTestCase
{
    use ShiftScenarios;

    /**
     * C-BUG-3 (SPEC.11, fixed in b0c7097): taking one proxy more than
     * MAX_EVENT_PROXY_PER_MEMBER (1 in .env.test) called getOwner() on the
     * array findBy() returns, an Error, instead of refusing politely.
     */
    public function testAMemberAlreadyHoldingTheMaximumOfProxiesIsRefusedPolitely(): void
    {
        static::createClient();
        $event = $this->anEvent();
        $holder = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary();
        $this->aProxyHeldBy($holder, $event);

        $client = static::createAuthenticatedClient($holder->getUser());
        $crawler = $client->request('GET', sprintf('/events/%d/proxy/take', $event->getId()));
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $client->submit($crawler->selectButton('J\'accepte une procuration')->form([
            'App_proxy[owner]' => $holder->getId(),
        ]));

        $this->assertTrue($client->getResponse()->isRedirect(sprintf('/events/%d/proxy/take', $event->getId())));
        $client->followRedirect();
        $this->assertStringContainsString('accepte déjà 1 procuration', $client->getResponse()->getContent());
        $this->assertSame(1, static::entityManager()->getRepository(Proxy::class)->count(['event' => $event]));
    }

    /**
     * A proxy waiting for its owner has none: removing it through a forged
     * URL is ignored (I-BUG-1: getOwner()->getUser() on null).
     */
    public function testRemovingAProxyWaitingForItsOwnerIsIgnored(): void
    {
        static::createClient();
        $event = $this->anEvent();
        $giver = static::persist(MembershipBuilder::aMembership()->build());
        $proxy = new Proxy();
        $proxy->setEvent($event);
        $proxy->setGiver($giver);
        static::persist($proxy);

        $client = static::createAuthenticatedClient($giver->getMainBeneficiary()->getUser());
        $client->request('POST', sprintf('/events/%d/proxy/%d/remove', $event->getId(), $proxy->getId()), ['_token' => static::csrfToken($client, 'event_proxy_lite_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertSame(1, static::entityManager()->getRepository(Proxy::class)->count(['event' => $event]));
    }

    public function testAnOwnerRemovesTheProxyHeWasWaitingToUse(): void
    {
        static::createClient();
        $event = $this->anEvent();
        $owner = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary();
        $proxy = $this->aProxyHeldBy($owner, $event);
        $proxyId = $proxy->getId();

        $client = static::createAuthenticatedClient($owner->getUser());
        $client->request('POST', sprintf('/events/%d/proxy/%d/remove', $event->getId(), $proxyId), ['_token' => static::csrfToken($client, 'event_proxy_lite_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertSame(['Ok, bien reçu'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Proxy::class)->find($proxyId));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testRemovingAProxyWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        static::createClient();
        $event = $this->anEvent();
        $owner = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary();
        $proxy = $this->aProxyHeldBy($owner, $event);

        $client = static::createAuthenticatedClient($owner->getUser());
        $client->request('POST', sprintf('/events/%d/proxy/%d/remove', $event->getId(), $proxy->getId()), null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertSame(1, static::entityManager()->getRepository(Proxy::class)->count(['event' => $event]));
    }

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    public function testRemovingAProxyByGetIsNotAllowed(): void
    {
        static::createClient();
        $event = $this->anEvent();
        $owner = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary();
        $proxy = $this->aProxyHeldBy($owner, $event);

        $client = static::createAuthenticatedClient($owner->getUser());
        $client->request('GET', sprintf('/events/%d/proxy/%d/remove', $event->getId(), $proxy->getId()));

        $this->assertSame(405, $client->getResponse()->getStatusCode());
        $this->assertSame(1, static::entityManager()->getRepository(Proxy::class)->count(['event' => $event]));
    }

    public function testTheEventPageOffersTheRemovalAsAFormWithItsToken(): void
    {
        static::createClient();
        $event = $this->anEvent();
        $event->setNeedProxy(true);
        static::persist($event);
        $owner = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary();
        $proxy = $this->aProxyHeldBy($owner, $event);
        $proxyId = $proxy->getId();
        $eventId = $event->getId();
        $username = $owner->getUser()->getUsername();

        static::entityManager()->clear();
        $client = static::createAuthenticatedClient($username);
        $crawler = $client->request('GET', '/events/');

        $form = $crawler->filterXPath(sprintf('//form[@method="post" and contains(@action, "/events/%d/proxy/%d/remove")]', $eventId, $proxyId));
        $this->assertCount(1, $form);
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
    }

    public function testAMemberGivesAnAnonymousProxyWithAValidToken(): void
    {
        static::createClient();
        $event = $this->anEvent();
        $giver = static::persist(MembershipBuilder::aMembership()->build());
        $giverId = $giver->getId();

        $client = static::createAuthenticatedClient($giver->getMainBeneficiary()->getUser());
        $client->request('POST', sprintf('/events/%d/proxy/give', $event->getId()), ['_token' => static::csrfToken($client, 'event_proxy_give_anonymous')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertSame(['Procuration acceptée !'], static::flashes($client)['success'] ?? []);
        $proxy = static::entityManager()->getRepository(Proxy::class)->findOneBy(['event' => $event]);
        $this->assertSame($giverId, $proxy->getGiver()->getId());
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testGivingAnAnonymousProxyWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        static::createClient();
        $event = $this->anEvent();
        $giver = static::persist(MembershipBuilder::aMembership()->build());

        $client = static::createAuthenticatedClient($giver->getMainBeneficiary()->getUser());
        $client->request('POST', sprintf('/events/%d/proxy/give', $event->getId()), null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertSame(0, static::entityManager()->getRepository(Proxy::class)->count(['event' => $event]));
    }

    public function testTheProxyPageOffersTheAnonymousProxyAsAFormWithItsToken(): void
    {
        static::createClient();
        $event = $this->anEvent();
        $event->setAnonymousProxy(true);
        static::persist($event);
        $giver = static::persist(MembershipBuilder::aMembership()->build());

        $client = static::createAuthenticatedClient($giver->getMainBeneficiary()->getUser());
        $crawler = $client->request('GET', sprintf('/events/%d/proxy/give', $event->getId()));

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $form = $crawler->filterXPath(sprintf('//form[@method="post" and @action="/events/%d/proxy/give"]', $event->getId()))
            ->reduce(fn($node) => $node->filterXPath('.//input[@name="_token"]')->count() > 0)
        ;
        $this->assertCount(1, $form);
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
    }

    private function anEvent(): Event
    {
        $event = new Event();
        $event->setTitle('General assembly');
        $event->setDate(new \DateTime('+10 days'));
        $event->setDisplayedHome(false);

        return static::persist($event);
    }

    private function aProxyHeldBy(Beneficiary $owner, Event $event): Proxy
    {
        $proxy = new Proxy();
        $proxy->setEvent($event);
        $proxy->setOwner($owner);

        return static::persist($proxy);
    }
}
