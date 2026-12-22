<?php

namespace App\Tests\Functional\Controller;

use App\Entity\HelloassoPayment;
use App\Entity\Membership;
use App\Helper\SwipeCard;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\ShiftScenarios;

/**
 * Resolving an orphan HelloAsso payment: the link mailed to its payer opens a
 * page that asks "is it you?", whose buttons are POST requests protected by a
 * CSRF token (helloasso_confirm_resolve_orphan, helloasso_orphan_exit_and_back).
 *
 * @internal
 */
class HelloassoOrphanTest extends FunctionalTestCase
{
    use ShiftScenarios;

    /**
     * A payment that is already linked to a registration is not linked a
     * second time (I-BUG-7: the confirmation dispatched ORPHAN_SOLVE without
     * checking, the GET link could be replayed).
     */
    public function testConfirmingAPaymentAlreadyLinkedChangesNothing(): void
    {
        $client = static::createClient();
        $owner = static::persist(MembershipBuilder::aMembership()->registeredOn(new \DateTime('-1 month'))->build());
        $payment = $this->aPaymentOf($owner, 'payer@example.org');
        $other = static::persist(MembershipBuilder::aMembership()->registeredOn()->build());
        static::logIn($client, $other->getMainBeneficiary()->getUser());

        $code = urlencode(static::getContainer()->get(SwipeCard::class)->vigenereEncode('payer@example.org'));
        $client->request('POST', sprintf('/helloasso/payment/%d/confirm_resolve_orphan/%s', $payment->getId(), $code), ['_token' => static::csrfToken($client, 'helloasso_confirm_resolve_orphan')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertArrayHasKey('error', static::flashes($client));
        $this->assertSame($owner->getLastRegistration()->getId(), static::reloaded($payment)->getRegistration()->getId());
        $this->assertCount(0, static::reloaded($other)->getRegistrations());
    }

    public function testConfirmingWithAValidTokenLinksThePaymentToTheMember(): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->registeredOn(new \DateTime('-13 months'))->build());
        $payment = $this->anOrphanPayment('payer@example.org');
        static::logIn($client, $member->getMainBeneficiary()->getUser());

        $client->request('POST', $this->confirmUrl($payment), ['_token' => static::csrfToken($client, 'helloasso_confirm_resolve_orphan')]);

        $this->assertTrue($client->getResponse()->isRedirect('/'));
        $this->assertSame(['Merci !'], static::flashes($client)['success'] ?? []);
        $this->assertNotNull(static::reloaded($payment)->getRegistration());
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testConfirmingWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->registeredOn(new \DateTime('-13 months'))->build());
        $payment = $this->anOrphanPayment('payer@example.org');
        static::logIn($client, $member->getMainBeneficiary()->getUser());

        $client->request('POST', $this->confirmUrl($payment), null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNull(static::reloaded($payment)->getRegistration());
    }

    public function testConfirmingByGetIsNotAllowed(): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->registeredOn(new \DateTime('-13 months'))->build());
        $payment = $this->anOrphanPayment('payer@example.org');
        static::logIn($client, $member->getMainBeneficiary()->getUser());

        $client->request('GET', $this->confirmUrl($payment));

        $this->assertSame(405, $client->getResponse()->getStatusCode());
        $this->assertNull(static::reloaded($payment)->getRegistration());
    }

    public function testDenyingLogsTheVisitorOutAndSendsThemBackToThePage(): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->build());
        $payment = $this->anOrphanPayment('payer@example.org');
        static::logIn($client, $member->getMainBeneficiary()->getUser());

        $client->request('POST', $this->exitUrl($payment), ['_token' => static::csrfToken($client, 'helloasso_orphan_exit_and_back')]);

        $this->assertStringStartsWith(sprintf('/helloasso/payment/%d/resolve_orphan/', $payment->getId()), (string) $client->getResponse()->headers->get('Location'));
        $client->followRedirect();
        $this->assertTrue($client->getResponse()->isRedirect('http://localhost/login'), 'The visitor is logged out.');
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDenyingWithoutAValidTokenIsForbiddenAndKeepsTheSession(?string $token): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->build());
        $payment = $this->anOrphanPayment('payer@example.org');
        static::logIn($client, $member->getMainBeneficiary()->getUser());

        $client->request('POST', $this->exitUrl($payment), null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $client->request('GET', sprintf('/helloasso/payment/%d/resolve_orphan/%s', $payment->getId(), $this->code('payer@example.org')));
        $this->assertSame(200, $client->getResponse()->getStatusCode(), 'The visitor is still logged in.');
    }

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    public function testDenyingByGetIsNotAllowed(): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->build());
        $payment = $this->anOrphanPayment('payer@example.org');
        static::logIn($client, $member->getMainBeneficiary()->getUser());

        $client->request('GET', $this->exitUrl($payment));

        $this->assertSame(405, $client->getResponse()->getStatusCode());
    }

    public function testThePageOffersBothAnswersAsFormsWithTheirTokens(): void
    {
        $client = static::createClient();
        $member = static::persist(MembershipBuilder::aMembership()->build());
        $payment = $this->anOrphanPayment('payer@example.org');
        static::logIn($client, $member->getMainBeneficiary()->getUser());

        $crawler = $client->request('GET', sprintf('/helloasso/payment/%d/resolve_orphan/%s', $payment->getId(), $this->code('payer@example.org')));

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        foreach (['confirm_resolve_orphan', 'orphan_exit_and_back'] as $action) {
            $form = $crawler->filterXPath(sprintf('//form[@method="post" and contains(@action, "/%s/")]', $action));
            $this->assertCount(1, $form, $action);
            $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
            $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
        }
    }

    private function code(string $email): string
    {
        return urlencode(static::getContainer()->get(SwipeCard::class)->vigenereEncode($email));
    }

    private function confirmUrl(HelloassoPayment $payment): string
    {
        return sprintf('/helloasso/payment/%d/confirm_resolve_orphan/%s', $payment->getId(), $this->code($payment->getEmail()));
    }

    private function exitUrl(HelloassoPayment $payment): string
    {
        return sprintf('/helloasso/payment/%d/orphan_exit_and_back/%s', $payment->getId(), $this->code($payment->getEmail()));
    }

    private function anOrphanPayment(string $email): HelloassoPayment
    {
        $payment = new HelloassoPayment();
        $payment->setPaymentId(random_int(1, 1000000000));
        $payment->setDate(new \DateTime('-1 month'));
        $payment->setAmount(10.0);
        $payment->setEmail($email);
        $payment->setPayerFirstName('Paula');
        $payment->setPayerLastName('Payer');
        $payment->setStatus('Authorized');

        return static::persist($payment);
    }

    private function aPaymentOf(Membership $membership, string $email): HelloassoPayment
    {
        $payment = new HelloassoPayment();
        $payment->setPaymentId(random_int(1, 1000000000));
        $payment->setDate(new \DateTime('-1 month'));
        $payment->setAmount(10.0);
        $payment->setEmail($email);
        $payment->setPayerFirstName('Paula');
        $payment->setPayerLastName('Payer');
        $payment->setStatus('Authorized');
        $payment->setRegistration($membership->getLastRegistration());

        return static::persist($payment);
    }
}
