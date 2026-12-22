<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Beneficiary;
use App\Entity\Membership;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\ShiftScenarios;

/**
 * Making another beneficiary the main one of a membership: a POST request
 * protected by a CSRF token.
 *
 * @internal
 */
class BeneficiarySetMainTest extends FunctionalTestCase
{
    use ShiftScenarios;

    public function testAValidTokenMakesTheBeneficiaryTheMainOne(): void
    {
        $client = static::createClient();
        $membership = $this->aMembershipOfTwo();
        $second = $this->secondBeneficiaryOf($membership);
        static::logIn($client, $this->anAdmin());

        $client->request('POST', '/beneficiary/' . $second->getId() . '/set_main', ['_token' => static::csrfToken($client, 'beneficiary_set_main')]);

        $this->assertTrue($client->getResponse()->isRedirect('/member/' . $membership->getMemberNumber() . '/show'));
        $this->assertSame(['Le changement de bénéficiaire principal a été effectué'], static::flashes($client)['success'] ?? []);
        $this->assertSame($second->getId(), static::reloaded($membership)->getMainBeneficiary()->getId());
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $membership = $this->aMembershipOfTwo();
        $mainId = $membership->getMainBeneficiary()->getId();
        $second = $this->secondBeneficiaryOf($membership);
        static::logIn($client, $this->anAdmin());

        $client->request('POST', '/beneficiary/' . $second->getId() . '/set_main', null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertSame($mainId, static::reloaded($membership)->getMainBeneficiary()->getId());
    }

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    public function testAGetRequestIsNotAllowed(): void
    {
        $client = static::createClient();
        $membership = $this->aMembershipOfTwo();
        $mainId = $membership->getMainBeneficiary()->getId();
        $second = $this->secondBeneficiaryOf($membership);
        static::logIn($client, $this->anAdmin());

        $client->request('GET', '/beneficiary/' . $second->getId() . '/set_main');

        $this->assertSame(405, $client->getResponse()->getStatusCode());
        $this->assertSame($mainId, static::reloaded($membership)->getMainBeneficiary()->getId());
    }

    public function testTheMembershipPageOffersTheActionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $membership = $this->aMembershipOfTwo();
        $secondId = $this->secondBeneficiaryOf($membership)->getId();
        static::logIn($client, $this->anAdmin());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/' . $membership->getMemberNumber() . '/show');

        $form = $crawler->filterXPath(sprintf('//form[@method="post" and contains(@action, "/beneficiary/%d/set_main")]', $secondId));
        $this->assertCount(1, $form);
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
    }

    private function aMembershipOfTwo(): Membership
    {
        return static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->named('Main', 'Beneficiary')->withAddress())
                ->withBeneficiary(BeneficiaryBuilder::aBeneficiary()->named('Second', 'Beneficiary')->withAddress())
                ->build()
        );
    }

    private function secondBeneficiaryOf(Membership $membership): Beneficiary
    {
        return $membership->getBeneficiaries()->filter(function (Beneficiary $b) use ($membership) {
            return $b->getId() !== $membership->getMainBeneficiary()->getId();
        })->first();
    }

    private function anAdmin(): User
    {
        return static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->withAddress()->withUser(UserBuilder::aUser()->withRoles('ROLE_ADMIN', 'ROLE_USER_MANAGER')))
                ->build()
        )->getMainBeneficiary()->getUser();
    }
}
