<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Beneficiary;
use App\Entity\Shift;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\ShiftScenarios;

/**
 * A shift reserved for the member who held it last cycle (lastShifter): the
 * member accepts it, which books it, or rejects it, which frees it for all.
 *
 * The link of the mail (a GET) only opens a page that asks for a confirmation:
 * the decision is a POST request protected by a CSRF token. The anonymous link
 * is covered by Security\ShiftSecurityTest.
 *
 * @internal
 */
class ShiftControllerReservationTest extends FunctionalTestCase
{
    use ShiftScenarios;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        static::loadFixtures(['period']);
    }

    public function testAcceptingBooksTheShiftForTheMember(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        static::logIn($client, $previous->getUser());

        $client->request('POST', '/shift/' . $shift->getId() . '/accept', ['_token' => static::csrfToken($client, 'shift_accept_reserved')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertSame(['Créneau réservé ! Merci ' . $previous->getFirstname()], static::flashes($client)['success'] ?? []);
        $shift = static::reloaded($shift);
        $this->assertSame($previous->getId(), $shift->getShifter()->getId());
        $this->assertSame($previous->getUser()->getId(), $shift->getBooker()->getId());
        $this->assertNull($shift->getLastShifter(), 'The reservation is consumed.');
        $this->assertFalse($shift->isFixe());
        $this->assertNotNull($shift->getBookedTime());
    }

    public function testAcceptingLogsTheShiftTimeOfTheMember(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        static::logIn($client, $previous->getUser());

        $client->request('POST', '/shift/' . $shift->getId() . '/accept', ['_token' => static::csrfToken($client, 'shift_accept_reserved')]);

        $this->assertSame(180, static::reloaded($previous->getMembership())->getShiftTimeCount());
    }

    public function testRejectingFreesTheReservationForEveryone(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        static::logIn($client, $previous->getUser());

        $client->request('POST', '/shift/' . $shift->getId() . '/reject', ['_token' => static::csrfToken($client, 'shift_reject_reserved')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $flashes = static::flashes($client);
        $this->assertSame(['Créneau libéré !'], $flashes['success'] ?? []);
        $this->assertCount(1, $flashes['warning'] ?? []);
        $shift = static::reloaded($shift);
        $this->assertNull($shift->getLastShifter());
        $this->assertNull($shift->getShifter(), 'Rejecting does not book anything.');
    }

    public function testTheHomePageShowsTheShiftWaitingForADecisionWithTheNameOfTheMember(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        static::logIn($client, $previous->getUser());

        $crawler = $client->request('GET', '/');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $card = $crawler->filterXPath('//div[@id="accept' . $shift->getId() . '"]/..');
        $this->assertStringContainsString($previous->getFirstname(), $card->text());
    }

    /**
     * @dataProvider decisions
     */
    public function testTheLinkOfTheMailOnlyAsksForConfirmation(string $decision): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        static::logIn($client, $previous->getUser());

        $crawler = $client->request('GET', '/shift/' . $shift->getId() . '/' . $decision);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $form = $crawler->filterXPath(sprintf('//form[@method="post" and contains(@action, "/shift/%d/%s")]', $shift->getId(), $decision));
        $this->assertCount(1, $form);
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $shift = static::reloaded($shift);
        $this->assertNull($shift->getShifter(), 'Opening the link books nothing.');
        $this->assertSame($previous->getId(), $shift->getLastShifter()->getId(), 'Opening the link frees nothing.');
    }

    /**
     * @dataProvider decisions
     */
    public function testTheConfirmationPageOfADecisionAlreadyTakenRedirectsWithAMessage(string $decision): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        $shift = static::reloaded($shift);
        $shift->setLastShifter(null);
        static::entityManager()->flush();
        static::logIn($client, $previous->getUser());

        $client->request('GET', '/shift/' . $shift->getId() . '/' . $decision);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertCount(1, static::flashes($client)['error'] ?? []);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function decisions(): array
    {
        return ['accept' => ['accept'], 'reject' => ['reject']];
    }

    /**
     * @dataProvider decisionsWithoutAValidToken
     */
    public function testADecisionWithoutAValidTokenIsForbiddenAndChangesNothing(string $decision, ?string $token): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        static::logIn($client, $previous->getUser());

        $client->request('POST', '/shift/' . $shift->getId() . '/' . $decision, null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $shift = static::reloaded($shift);
        $this->assertNull($shift->getShifter());
        $this->assertSame($previous->getId(), $shift->getLastShifter()->getId());
    }

    /**
     * @return array<string, array{string, null|string}>
     */
    public static function decisionsWithoutAValidToken(): array
    {
        return [
            'accept, no token' => ['accept', null],
            'accept, forged token' => ['accept', 'not-a-valid-token'],
            'reject, no token' => ['reject', null],
            'reject, forged token' => ['reject', 'not-a-valid-token'],
        ];
    }

    public function testAMemberWhoIsNotTheReservedOneCannotAccept(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        $other = static::aMembership()->getMainBeneficiary();
        static::logIn($client, $other->getUser());

        $client->request('POST', '/shift/' . $shift->getId() . '/accept', ['_token' => static::csrfToken($client, 'shift_accept_reserved')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertSame(["Impossible d'accepter la réservation"], static::flashes($client)['error'] ?? []);
        $shift = static::reloaded($shift);
        $this->assertNull($shift->getShifter());
        $this->assertSame($previous->getId(), $shift->getLastShifter()->getId(), 'The reservation is untouched.');
    }

    public function testAMemberWhoIsNotTheReservedOneCannotReject(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        $other = static::aMembership()->getMainBeneficiary();
        static::logIn($client, $other->getUser());

        $client->request('POST', '/shift/' . $shift->getId() . '/reject', ['_token' => static::csrfToken($client, 'shift_reject_reserved')]);

        $this->assertSame(['Impossible de rejeter la réservation'], static::flashes($client)['error'] ?? []);
        $this->assertSame($previous->getId(), static::reloaded($shift)->getLastShifter()->getId());
    }

    public function testAShiftManagerCanAcceptOnBehalfOfTheReservedMember(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        $manager = static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->withUser(UserBuilder::aUser()->withRoles('ROLE_SHIFT_MANAGER')))
                ->build()
        )->getMainBeneficiary()->getUser();
        static::logIn($client, $manager);

        $client->request('POST', '/shift/' . $shift->getId() . '/accept', ['_token' => static::csrfToken($client, 'shift_accept_reserved')]);

        $shift = static::reloaded($shift);
        $this->assertSame($previous->getId(), $shift->getShifter()->getId(), 'The shifter is the reserved member, not the manager.');
        $this->assertSame($manager->getId(), $shift->getBooker()->getId());
    }

    public function testADecisionAlreadyTakenCannotBeTakenAgain(): void
    {
        $client = static::createClient();
        [$shift, $previous] = $this->aShiftReservedFor();
        static::logIn($client, $previous->getUser());
        $client->request('POST', '/shift/' . $shift->getId() . '/reject', ['_token' => static::csrfToken($client, 'shift_reject_reserved')]);

        $client->request('POST', '/shift/' . $shift->getId() . '/accept', ['_token' => static::csrfToken($client, 'shift_accept_reserved')]);

        $this->assertSame(['Oups, ce créneau a déjà été confirmé / refusé, ou le délai de reservation est écoulé.'], static::flashes($client)['error'] ?? []);
        $this->assertNull(static::reloaded($shift)->getShifter());
    }

    public function testAnUnknownShiftIs404(): void
    {
        $client = static::createClient();
        $member = static::aMembership()->getMainBeneficiary();
        static::logIn($client, $member->getUser());

        $client->request('POST', '/shift/99999999/accept', ['_token' => static::csrfToken($client, 'shift_accept_reserved')]);

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    /**
     * A free shift of tomorrow, in a bucket another member already holds,
     * reserved for the member who held it last cycle.
     *
     * @return array{Shift, Beneficiary}
     */
    private function aShiftReservedFor(): array
    {
        $previous = static::aMembership()->getMainBeneficiary();
        $shift = static::aBookableShift();
        $shift->setLastShifter($previous);
        static::persist($shift);
        static::entityManager()->clear();

        return [$shift, $previous];
    }
}
