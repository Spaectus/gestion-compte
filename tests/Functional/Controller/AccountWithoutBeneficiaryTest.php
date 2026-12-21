<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Beneficiary;
use App\Entity\Event;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\UserBuilder;

/**
 * Un compte sans bénéficiaire (par exemple un administrateur technique) n'est
 * pas un membre : les pages réservées aux membres le renvoient à l'accueil
 * au lieu de planter.
 *
 * @internal
 */
class AccountWithoutBeneficiaryTest extends FunctionalTestCase
{
    /**
     * @dataProvider memberOnlyPages
     */
    public function testMemberOnlyPagesRedirectToTheHomepage(string $path): void
    {
        static::createClient();
        $event = $this->anEvent();
        $user = static::persist(UserBuilder::aUser()->build());
        $this->assertNull(static::entityManager()->getRepository(Beneficiary::class)->findOneBy(['user' => $user]), 'Precondition: the account has no beneficiary.');
        $client = static::createAuthenticatedClient($user);

        $client->request('GET', str_replace('{event}', (string) $event->getId(), $path));

        $this->assertTrue($client->getResponse()->isRedirect('/'));
    }

    /**
     * @return array<string, array{string}>
     */
    public function memberOnlyPages(): array
    {
        return [
            'give a proxy' => ['/events/{event}/proxy/give'],
            'take a proxy' => ['/events/{event}/proxy/take'],
            'self register' => ['/user/self_register'],
        ];
    }

    private function anEvent(): Event
    {
        $event = new Event();
        $event->setTitle('General assembly');
        $event->setDate(new \DateTime('+10 days'));
        $event->setDisplayedHome(false);

        return static::persist($event);
    }
}
