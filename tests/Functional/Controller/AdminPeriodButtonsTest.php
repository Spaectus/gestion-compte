<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Job;
use App\Entity\Period;
use App\Entity\PeriodPosition;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ButtonFormAssertions;
use App\Tests\Support\ShiftScenarios;

/**
 * The buttons of the page of a period ("créneau type"): delete the period,
 * delete a position, free a position. Small forms with a CSRF token (and a
 * _method field for the deletions).
 *
 * @internal
 */
class AdminPeriodButtonsTest extends FunctionalTestCase
{
    use ButtonFormAssertions;
    use ShiftScenarios;

    public function testDeletingAPeriodWithAValidToken(): void
    {
        $client = static::createClient();
        $id = $this->aPeriod()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/period/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_period_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/period/'));
        $this->assertNull(static::entityManager()->getRepository(Period::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAPeriodWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $id = $this->aPeriod()->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', '/admin/period/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Period::class)->find($id));
    }

    public function testDeletingAPositionWithAValidToken(): void
    {
        $client = static::createClient();
        $position = $this->aPosition();
        $url = '/admin/period/' . $position->getPeriod()->getId() . '/position/' . $position->getId();
        $id = $position->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', $url, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'admin_periodposition_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/period/' . $position->getPeriod()->getId() . '/edit'));
        $this->assertNull(static::entityManager()->getRepository(PeriodPosition::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAPositionWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $position = $this->aPosition();
        $url = '/admin/period/' . $position->getPeriod()->getId() . '/position/' . $position->getId();
        $id = $position->getId();
        static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));

        $client->request('POST', $url, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(PeriodPosition::class)->find($id));
    }

    public function testFreeingAPositionWithAValidToken(): void
    {
        $client = static::createClient();
        $position = $this->aPosition(true);
        $url = '/admin/period/' . $position->getPeriod()->getId() . '/position/' . $position->getId() . '/free';
        static::logIn($client, static::aUserWithRole('ROLE_SHIFT_MANAGER'));

        $client->request('POST', $url, ['_token' => static::csrfToken($client, 'admin_periodposition_free')]);

        $this->assertTrue($client->getResponse()->isRedirect('/admin/period/' . $position->getPeriod()->getId() . '/edit'));
        $this->assertNull(static::reloaded($position)->getShifter());
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testFreeingAPositionWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $position = $this->aPosition(true);
        $url = '/admin/period/' . $position->getPeriod()->getId() . '/position/' . $position->getId() . '/free';
        static::logIn($client, static::aUserWithRole('ROLE_SHIFT_MANAGER'));

        $client->request('POST', $url, static::buttonParameters('POST', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::reloaded($position)->getShifter());
    }

    public function testThePeriodPageOffersTheDeletionsAndTheFreeingAsFormsWithTheirTokens(): void
    {
        $this->withFlyAndFixed(function (): void {
            $client = static::createClient();
            $free = $this->aPosition();
            $booked = $this->aPosition(true, $free->getPeriod());
            $period = $free->getPeriod()->getId();
            static::logIn($client, static::aUserWithRole('ROLE_ADMIN'));
            static::entityManager()->clear();

            $crawler = $client->request('GET', '/admin/period/' . $period . '/edit');

            $this->assertSame(200, $client->getResponse()->getStatusCode());
            $this->assertButtonForm($crawler, '/admin/period/' . $period);
            $this->assertButtonForm($crawler, '/admin/period/' . $period . '/position/' . $free->getId());
            $this->assertButtonForm($crawler, '/admin/period/' . $period . '/position/' . $booked->getId() . '/free', 'POST');
            // a booked position cannot be deleted
            $this->assertCount(0, $crawler->filterXPath('//form[@action="/admin/period/' . $period . '/position/' . $booked->getId() . '"]'));
        });
    }

    private function withFlyAndFixed(callable $test): void
    {
        $previous = [$_SERVER['USE_FLY_AND_FIXED'] ?? null, $_ENV['USE_FLY_AND_FIXED'] ?? null];
        $_SERVER['USE_FLY_AND_FIXED'] = $_ENV['USE_FLY_AND_FIXED'] = 'true';
        putenv('USE_FLY_AND_FIXED=true');

        try {
            $test();
        } finally {
            foreach (['_SERVER' => $previous[0], '_ENV' => $previous[1]] as $name => $value) {
                if (null === $value) {
                    unset($GLOBALS[$name]['USE_FLY_AND_FIXED']);
                } else {
                    $GLOBALS[$name]['USE_FLY_AND_FIXED'] = $value;
                }
            }
            putenv('USE_FLY_AND_FIXED=false');
        }
    }

    private function aPeriod(): Period
    {
        $job = new Job();
        $job->setName('A job ' . uniqid());
        $job->setColor('blue');
        $job->setMinShifterAlert(2);
        $job->setEnabled(true);

        $period = new Period();
        $period->setDayOfWeek(1);
        $period->setStart(new \DateTime('09:00'));
        $period->setEnd(new \DateTime('12:00'));
        $period->setJob($job);

        return static::persist($period, $job);
    }

    private function aPosition(bool $booked = false, ?Period $period = null): PeriodPosition
    {
        $period ??= $this->aPeriod();

        $position = new PeriodPosition();
        $position->setPeriod($period);
        $position->setNewBeneficiaryOnly(false);
        $position->setWeekCycle('A');
        if ($booked) {
            $position->setShifter(static::aMembership()->getMainBeneficiary());
            $position->setBookedTime(new \DateTime());
        }
        $period->addPosition($position);

        return static::persist($position, $period);
    }
}
