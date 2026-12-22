<?php

namespace App\Tests\Functional\Controller;

use App\Entity\ClosingException;
use App\Entity\EventKind;
use App\Entity\OpeningHourKind;
use App\Entity\ShiftExemption;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ButtonFormAssertions;
use App\Tests\Support\ShiftScenarios;

/**
 * The "Supprimer" buttons of the settings pages of the administrators: forms
 * that send DELETE (through the _method field) with a CSRF token.
 *
 * @internal
 */
class AdminSettingsDeleteButtonsTest extends FunctionalTestCase
{
    use ButtonFormAssertions;
    use ShiftScenarios;

    public function testDeletingAnEventKindWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->anEventKind()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/events/kinds/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_event_kind_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/events/kinds/'));
        $this->assertSame(['Le type d\'événement a bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(EventKind::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAnEventKindWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->anEventKind()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/events/kinds/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(EventKind::class)->find($id));
    }

    public function testTheEventKindEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->anEventKind()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/events/kinds/' . $id . '/edit');

        $this->assertButtonForm($crawler, '/admin/events/kinds/' . $id);
    }

    public function testDeletingAnOpeningHourKindWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->anOpeningHourKind()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/openinghours/kinds/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_openinghour_kind_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/openinghours/kinds/'));
        $this->assertSame(['Le type d\'horaire d\'ouverture a bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(OpeningHourKind::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAnOpeningHourKindWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->anOpeningHourKind()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/openinghours/kinds/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(OpeningHourKind::class)->find($id));
    }

    public function testTheOpeningHourKindEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->anOpeningHourKind()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/openinghours/kinds/' . $id . '/edit');

        $this->assertButtonForm($crawler, '/admin/openinghours/kinds/' . $id);
    }

    public function testDeletingAShiftExemptionWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aShiftExemption()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/admin/shifts/exemptions/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_shiftexemption_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/shifts/exemptions/'));
        $this->assertSame(['Le motif d\'exemption bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(ShiftExemption::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAShiftExemptionWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aShiftExemption()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/admin/shifts/exemptions/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(ShiftExemption::class)->find($id));
    }

    public function testTheShiftExemptionEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->aShiftExemption()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/shifts/exemptions/' . $id . '/edit');

        $this->assertButtonForm($crawler, '/admin/shifts/exemptions/' . $id);
    }

    public function testDeletingAClosingExceptionWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aClosingException('+10 days')->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/closingexceptions/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_closingexception_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/closingexceptions/'));
        $this->assertSame(['La fermeture exceptionnelle a bien été supprimée !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(ClosingException::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAClosingExceptionWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aClosingException('+10 days')->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/closingexceptions/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(ClosingException::class)->find($id));
    }

    public function testTheClosingExceptionPagesOfferTheDeletionOfAnUpcomingOneOnly(): void
    {
        $client = static::createClient();
        $upcoming = $this->aClosingException('+10 days')->getId();
        $past = $this->aClosingException('-10 days')->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
        static::entityManager()->clear();

        foreach (['/admin/closingexceptions/', '/admin/closingexceptions/list'] as $page) {
            $crawler = $client->request('GET', $page);

            $this->assertButtonForm($crawler, '/admin/closingexceptions/' . $upcoming);
            $this->assertCount(0, $crawler->filterXPath('//form[@action="/admin/closingexceptions/' . $past . '"]'), $page);
        }
    }

    private function anEventKind(): EventKind
    {
        $kind = new EventKind();
        $kind->setName('A kind ' . uniqid());

        return static::persist($kind);
    }

    private function anOpeningHourKind(): OpeningHourKind
    {
        $kind = new OpeningHourKind();
        $kind->setName('A kind ' . uniqid());
        $kind->setEnabled(false);

        return static::persist($kind);
    }

    private function aShiftExemption(): ShiftExemption
    {
        $exemption = new ShiftExemption();
        $exemption->setName('An exemption ' . uniqid());

        return static::persist($exemption);
    }

    private function aClosingException(string $date): ClosingException
    {
        $closing = new ClosingException();
        $closing->setDate(new \DateTime($date));
        $closing->setReason('A reason');

        return static::persist($closing);
    }
}
