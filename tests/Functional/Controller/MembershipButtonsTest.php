<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Beneficiary;
use App\Entity\Membership;
use App\Entity\TimeLog;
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

    public function testTheMembershipPageOffersChangingTheFlyingStatusAndClosingTheAccountAsFormsWithTheirTokens(): void
    {
        $this->withFlyAndFixed(function (): void {
            $client = static::createClient();
            $member = static::aMembership();
            $id = $member->getId();
            static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
            static::entityManager()->clear();

            $crawler = $client->request('GET', '/member/' . $member->getMemberNumber() . '/show');

            $this->assertSame(200, $client->getResponse()->getStatusCode());
            $flying = $this->assertButtonForm($crawler, '/member/' . $id . '/flying', 'POST');
            $this->assertSame('1', $flying->filterXPath('.//input[@name="flying"]')->attr('value'));
            $withdrawn = $this->assertButtonForm($crawler, '/member/' . $id . '/withdrawn', 'POST');
            $this->assertSame('1', $withdrawn->filterXPath('.//input[@name="withdrawn"]')->attr('value'));
        }, 'Membership');
    }

    public function testTheFlyingAndWithdrawnFormsOfAnAlreadyFlyingClosedMemberAskForTheOppositeChange(): void
    {
        $this->withFlyAndFixed(function (): void {
            $client = static::createClient();
            $member = static::persist(MembershipBuilder::aMembership()->flying()->withdrawn()->build());
            $id = $member->getId();
            static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
            static::entityManager()->clear();

            $crawler = $client->request('GET', '/member/' . $member->getMemberNumber() . '/show');

            $this->assertSame('0', $this->assertButtonForm($crawler, '/member/' . $id . '/flying', 'POST')->filterXPath('.//input[@name="flying"]')->attr('value'));
            $this->assertSame('0', $this->assertButtonForm($crawler, '/member/' . $id . '/withdrawn', 'POST')->filterXPath('.//input[@name="withdrawn"]')->attr('value'));
        }, 'Membership');
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testChangingTheFlyingStatusOrClosingWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/member/' . $member->getId() . '/flying', static::buttonParameters('POST', $token) + ['flying' => 1]);
        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $client->request('POST', '/member/' . $member->getId() . '/withdrawn', static::buttonParameters('POST', $token) + ['withdrawn' => 1]);
        $this->assertSame(403, $client->getResponse()->getStatusCode());

        $reloaded = static::reloaded($member);
        $this->assertFalse($reloaded->isFlying());
        $this->assertFalse($reloaded->isWithdrawn());
    }

    public function testTheValueToSetIsRequired(): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/member/' . $member->getId() . '/flying', ['_token' => static::csrfToken($client, 'member_flying')]);
        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $client->request('POST', '/member/' . $member->getId() . '/withdrawn', ['_token' => static::csrfToken($client, 'member_withdrawn')]);
        $this->assertSame(400, $client->getResponse()->getStatusCode());

        $this->assertFalse(static::reloaded($member)->isWithdrawn());
    }

    public function testTheMembershipPageOffersASuperAdminToDeleteTheAccountAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        $id = $member->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/' . $member->getMemberNumber() . '/show');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertButtonForm($crawler, '/member/' . $id);
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAMembershipWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        $id = $member->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/member/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Membership::class)->find($id));
    }

    public function testDeletingATimeLogWithAValidToken(): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        $id = $this->aTimeLog($member)->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/time_log/' . $member->getId() . '/timelog_delete/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'member_timelog_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/member/' . $member->getMemberNumber() . '/show'));
        $this->assertSame(['Time log supprimé'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(TimeLog::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingATimeLogWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        $id = $this->aTimeLog($member)->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/time_log/' . $member->getId() . '/timelog_delete/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(TimeLog::class)->find($id));
    }

    public function testTheMembershipPageOffersASuperAdminToDeleteATimeLogAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $member = static::aMembership();
        $id = $this->aTimeLog($member)->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/' . $member->getMemberNumber() . '/show');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertButtonForm($crawler, '/time_log/' . $member->getId() . '/timelog_delete/' . $id);
    }

    private function aTimeLog(Membership $member): TimeLog
    {
        $timeLog = new TimeLog();
        $timeLog->setMembership($member);
        $timeLog->setTime(60);
        $timeLog->setType(TimeLog::TYPE_CUSTOM);
        $timeLog->setDescription('A correction');

        return static::persist($timeLog);
    }

    public function testTheMembershipPageOffersDetachingAndDeletingABeneficiaryAsFormsWithTheirTokens(): void
    {
        $client = static::createClient();
        $membership = $this->aMembershipOfTwo();
        $second = $membership->getBeneficiaries()->filter(function (Beneficiary $b) use ($membership) {
            return $b->getId() !== $membership->getMainBeneficiary()->getId();
        })->first();
        $main = $membership->getMainBeneficiary();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/' . $membership->getMemberNumber() . '/show');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertButtonForm($crawler, '/beneficiary/' . $second->getId() . '/detach', 'POST');
        $this->assertButtonForm($crawler, '/beneficiary/' . $second->getId());
        // the main beneficiary cannot be detached
        $this->assertCount(0, $crawler->filterXPath('//form[@action="/beneficiary/' . $main->getId() . '/detach"]'));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDetachingOrDeletingABeneficiaryWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $membership = $this->aMembershipOfTwo();
        $second = $membership->getBeneficiaries()->filter(function (Beneficiary $b) use ($membership) {
            return $b->getId() !== $membership->getMainBeneficiary()->getId();
        })->first();
        $id = $second->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/beneficiary/' . $id . '/detach', static::buttonParameters('POST', $token));
        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $client->request('POST', '/beneficiary/' . $id, static::buttonParameters('DELETE', $token));
        $this->assertSame(403, $client->getResponse()->getStatusCode());

        $reloaded = static::entityManager()->find(Beneficiary::class, $id);
        $this->assertNotNull($reloaded);
        $this->assertSame($membership->getId(), $reloaded->getMembership()->getId());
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

    private function aUserManager(): User
    {
        return static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->withUser(UserBuilder::aUser()->withRoles('ROLE_USER_MANAGER')))
                ->build()
        )->getMainBeneficiary()->getUser();
    }
}
