<?php

namespace App\Tests\Functional\Controller;

use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\ButtonFormAssertions;
use App\Tests\Support\ShiftScenarios;

/**
 * The buttons of the page of a membership (freeze, unfreeze, ask for a freeze
 * change, ...): small forms with a CSRF token. What they do, and who may
 * press them, is in MembershipControllerStateTest.
 *
 * @internal
 */
class MembershipButtonsTest extends FunctionalTestCase
{
    use ButtonFormAssertions;
    use ShiftScenarios;

    public function testTheMembershipPageOffersFreezingAndAskingForAFreezeChangeAsFormsWithTheirTokens(): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        $id = $member->getId();
        static::logIn($client, $this->aUserManager());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/' . $member->getMemberNumber() . '/show');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertButtonForm($crawler, '/member/' . $id . '/freeze', 'POST');
        $this->assertButtonForm($crawler, '/member/' . $id . '/freeze_change', 'POST');
        $this->assertCount(0, $crawler->filterXPath('//form[@action="/member/' . $id . '/unfreeze"]'));
    }

    public function testTheMembershipPageOfAFrozenMemberOffersUnfreezingAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->frozen()->build());
        $id = $member->getId();
        static::logIn($client, $this->aUserManager());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/' . $member->getMemberNumber() . '/show');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertButtonForm($crawler, '/member/' . $id . '/unfreeze', 'POST');
        $this->assertButtonForm($crawler, '/member/' . $id . '/freeze_change', 'POST');
        $this->assertCount(0, $crawler->filterXPath('//form[@action="/member/' . $id . '/freeze"]'));
    }

    public function testTheHomepageOffersAMemberToAskForTheFreezeAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        $id = $member->getId();
        static::logIn($client, $member->getMainBeneficiary()->getUser());
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $form = $crawler->filterXPath('//form[@method="post" and @action="/member/' . $id . '/freeze_change"]');
        $this->assertCount(1, $form);
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
    }

    private function aUserManager(): User
    {
        return static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->withUser(UserBuilder::aUser()->withRoles('ROLE_USER_MANAGER')))
                ->build()
        )->getMainBeneficiary()->getUser();
    }
}
