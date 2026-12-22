<?php

namespace App\Tests\Functional\Controller;

use App\Entity\ClosingException;
use App\Entity\Commission;
use App\Entity\Event;
use App\Entity\EventKind;
use App\Entity\Job;
use App\Entity\MembershipShiftExemption;
use App\Entity\OpeningHour;
use App\Entity\OpeningHourKind;
use App\Entity\Proxy;
use App\Entity\ShiftExemption;
use App\Entity\Task;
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

    public function testDeletingAnUpcomingMembershipShiftExemptionWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aMembershipShiftExemption('+10 days')->getId();
        static::logIn($client, static::aUserWithRole('ROLE_USER_MANAGER'));

        $client->request('POST', '/admin/membershipshiftexemption/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_membershipshiftexemption_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/membershipshiftexemption/'));
        $this->assertSame(['L\'exemption de créneau a bien été supprimée !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(MembershipShiftExemption::class)->find($id));
    }

    public function testAnExemptionAlreadyStartedIsKeptForAUserManagerEvenWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aMembershipShiftExemption('-10 days')->getId();
        static::logIn($client, static::aUserWithRole('ROLE_USER_MANAGER'));

        $client->request('POST', '/admin/membershipshiftexemption/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_membershipshiftexemption_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/membershipshiftexemption/' . $id . '/edit'));
        $this->assertNotNull(static::entityManager()->getRepository(MembershipShiftExemption::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAMembershipShiftExemptionWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aMembershipShiftExemption('+10 days')->getId();
        static::logIn($client, static::aUserWithRole('ROLE_USER_MANAGER'));

        $client->request('POST', '/admin/membershipshiftexemption/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(MembershipShiftExemption::class)->find($id));
    }

    public function testTheMembershipShiftExemptionEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->aMembershipShiftExemption('+10 days')->getId();
        static::logIn($client, static::aUserWithRole('ROLE_USER_MANAGER'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/membershipshiftexemption/' . $id . '/edit');

        $this->assertButtonForm($crawler, '/admin/membershipshiftexemption/' . $id);
    }

    public function testDeletingAnOpeningHourWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->anOpeningHour()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/openinghours/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_openinghour_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/openinghours/'));
        $this->assertSame(["L'horaire a bien été supprimée !"], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(OpeningHour::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAnOpeningHourWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->anOpeningHour()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/openinghours/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(OpeningHour::class)->find($id));
    }

    public function testTheOpeningHourEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->anOpeningHour()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/openinghours/edit/' . $id);

        $this->assertButtonForm($crawler, '/admin/openinghours/' . $id);
    }

    public function testDeletingAnEventWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->anEvent()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/events/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_event_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/events/'));
        $this->assertSame(['L\'événement a bien été supprimé !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Event::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAnEventWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->anEvent()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/events/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Event::class)->find($id));
    }

    public function testTheEventEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->anEvent()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/events/' . $id . '/edit');

        $this->assertButtonForm($crawler, '/admin/events/' . $id);
    }

    public function testDeletingAProxyWithAValidToken(): void
    {
        $client = static::createClient();
        $proxy = $this->aProxy();
        $url = '/admin/events/' . $proxy->getEvent()->getId() . '/proxies/' . $proxy->getId();
        $id = $proxy->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', $url, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_event_proxy_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/events/' . $proxy->getEvent()->getId() . '/proxies'));
        $this->assertSame(['La procuration a bien été supprimée !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Proxy::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAProxyWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $proxy = $this->aProxy();
        $url = '/admin/events/' . $proxy->getEvent()->getId() . '/proxies/' . $proxy->getId();
        $id = $proxy->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', $url, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Proxy::class)->find($id));
    }

    public function testTheProxyEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $proxy = $this->aProxy();
        $url = '/admin/events/' . $proxy->getEvent()->getId() . '/proxies/' . $proxy->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', $url);

        $this->assertButtonForm($crawler, $url);
    }

    public function testDeletingAJobWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aJob()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/admin/job/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'job_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/job/'));
        $this->assertSame(['Le poste a bien été supprimée !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Job::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAJobWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aJob()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/admin/job/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Job::class)->find($id));
    }

    public function testTheJobEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->aJob()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/admin/job/' . $id . '/edit');

        $this->assertButtonForm($crawler, '/admin/job/' . $id);
    }

    public function testDeletingATaskWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aTask()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/tasks/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'task_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/tasks/'));
        $this->assertSame(['La tache a bien été supprimée !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Task::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingATaskWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aTask()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/tasks/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Task::class)->find($id));
    }

    public function testTheTaskEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->aTask()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/tasks/edit/' . $id);

        $this->assertButtonForm($crawler, '/tasks/' . $id);
    }

    public function testDeletingACommissionWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aCommission()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/commissions/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'commission_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/commissions/'));
        $this->assertSame(['La commission a bien été supprimée !'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Commission::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingACommissionWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aCommission()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));

        $client->request('POST', '/commissions/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Commission::class)->find($id));
    }

    public function testTheCommissionEditPageOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $id = $this->aCommission()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_SUPER_ADMIN'));
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/commissions/' . $id . '/edit');

        $this->assertButtonForm($crawler, '/commissions/' . $id);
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

    private function aMembershipShiftExemption(string $start): MembershipShiftExemption
    {
        $kind = new ShiftExemption();
        $kind->setName('An exemption ' . uniqid());

        $exemption = new MembershipShiftExemption();
        $exemption->setShiftExemption($kind);
        $exemption->setDescription('A reason');
        $exemption->setMembership(static::aMembership());
        $exemption->setStart(new \DateTime($start));
        $exemption->setEnd(new \DateTime($start . ' +30 days'));

        return static::persist($exemption, $kind);
    }

    private function anOpeningHour(): OpeningHour
    {
        $kind = new OpeningHourKind();
        $kind->setName('A kind ' . uniqid());
        $kind->setEnabled(false);

        $hour = new OpeningHour();
        $hour->setDayOfWeek(1);
        $hour->setStart(new \DateTime('09:00'));
        $hour->setEnd(new \DateTime('18:00'));
        $hour->setClosed(false);
        $hour->setKind($kind);

        return static::persist($hour, $kind);
    }

    private function anEvent(): Event
    {
        $event = new Event();
        $event->setTitle('General assembly');
        $event->setDate(new \DateTime('+10 days'));
        $event->setDisplayedHome(false);

        return static::persist($event);
    }

    private function aProxy(): Proxy
    {
        $proxy = new Proxy();
        $proxy->setEvent($this->anEvent());
        $proxy->setOwner(static::aMembership()->getMainBeneficiary());

        return static::persist($proxy);
    }

    private function aJob(): Job
    {
        $job = new Job();
        $job->setName('A job ' . uniqid());
        $job->setColor('blue');
        $job->setMinShifterAlert(2);
        $job->setEnabled(true);

        return static::persist($job);
    }

    private function aTask(): Task
    {
        $task = new Task();
        $task->setTitle('A task');
        $task->setPriority(1);
        $task->setClosed(false);
        $task->setDueDate(new \DateTime('+10 days'));

        return static::persist($task);
    }

    private function aCommission(): Commission
    {
        $commission = new Commission();
        $commission->setName('A commission ' . uniqid());
        $commission->setDescription('What it does');
        $commission->setEmail('commission@example.test');

        return static::persist($commission);
    }

    private function aClosingException(string $date): ClosingException
    {
        $closing = new ClosingException();
        $closing->setDate(new \DateTime($date));
        $closing->setReason('A reason');

        return static::persist($closing);
    }
}
