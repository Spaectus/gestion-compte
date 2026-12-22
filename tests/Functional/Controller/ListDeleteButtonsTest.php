<?php

namespace App\Tests\Functional\Controller;

use App\Entity\HelloassoPayment;
use App\Entity\Membership;
use App\Entity\ProcessUpdate;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ButtonFormAssertions;
use App\Tests\Support\ShiftScenarios;

/**
 * The delete buttons shown in the lists (one small form per line, with a CSRF
 * token, sent as DELETE through the _method field).
 *
 * @internal
 */
class ListDeleteButtonsTest extends FunctionalTestCase
{
    use ButtonFormAssertions;
    use ShiftScenarios;

    public function testDeletingAProcessUpdateWithAValidToken(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_PROCESS_MANAGER');
        $id = $this->aProcessUpdate($manager)->getId();
        static::logIn($client, $manager);

        $client->request('POST', '/process/updates/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'process_update_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/process/updates/'));
        $this->assertSame(["l'entrée a bien été supprimée"], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(ProcessUpdate::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAProcessUpdateWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_PROCESS_MANAGER');
        $id = $this->aProcessUpdate($manager)->getId();
        static::logIn($client, $manager);

        $client->request('POST', '/process/updates/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(ProcessUpdate::class)->find($id));
    }

    public function testTheProcessUpdateListOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_PROCESS_MANAGER');
        $id = $this->aProcessUpdate($manager)->getId();
        static::logIn($client, $manager);
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/process/updates/');

        $this->assertButtonForm($crawler, '/process/updates/' . $id);
    }

    public function testDeletingAHelloassoPaymentWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aHelloassoPayment()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/helloasso/payments/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'helloasso_payment_remove')]);

        $this->assertTrue($client->getResponse()->isRedirect('/helloasso/payments'));
        $this->assertSame(['Le paiement a bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(HelloassoPayment::class)->find($id));
    }

    public function testAHelloassoPaymentLinkedToARegistrationIsKeptEvenWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aHelloassoPayment(static::aMembership())->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/helloasso/payments/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'helloasso_payment_remove')]);

        $this->assertSame(['ce paiement est lié à une adhésion'], static::flashes($client)['error'] ?? []);
        $this->assertNotNull(static::entityManager()->getRepository(HelloassoPayment::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAHelloassoPaymentWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aHelloassoPayment()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/helloasso/payments/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(HelloassoPayment::class)->find($id));
    }

    public function testTheHelloassoPaymentsListOffersTheDeletionOfAnOrphanPaymentAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $orphan = $this->aHelloassoPayment()->getId();
        $linked = $this->aHelloassoPayment(static::aMembership())->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/helloasso/payments');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->assertButtonForm($crawler, '/helloasso/payments/' . $orphan);
        $this->assertCount(0, $crawler->filterXPath('//form[@action="/helloasso/payments/' . $linked . '"]'));
    }

    private function aHelloassoPayment(?Membership $membership = null): HelloassoPayment
    {
        $payment = new HelloassoPayment();
        $payment->setPaymentId(random_int(1, 1000000000));
        $payment->setDate(new \DateTime('-1 month'));
        $payment->setAmount(10.0);
        $payment->setEmail('payer@example.org');
        $payment->setPayerFirstName('Paula');
        $payment->setPayerLastName('Payer');
        $payment->setCampaignId(1);
        $payment->setStatus('Authorized');
        if (null !== $membership) {
            $payment->setRegistration($membership->getLastRegistration());
        }

        return static::persist($payment);
    }

    private function aProcessUpdate(User $author): ProcessUpdate
    {
        $update = new ProcessUpdate();
        $update->setTitle('An update');
        $update->setDescription('What changed');
        $update->setDate(new \DateTime());
        $update->setAuthor($author);

        return static::persist($update);
    }
}
