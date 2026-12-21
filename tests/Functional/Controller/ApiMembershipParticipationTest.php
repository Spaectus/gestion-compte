<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Membership;
use App\Entity\TimeLog;
use App\Service\MembershipService;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ApiRequests;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\ShiftBuilder;

/**
 * GET /api/v1/memberships/participation: the minutes of the shifts by cycle.
 *
 * @internal
 */
class ApiMembershipParticipationTest extends FunctionalTestCase
{
    use ApiRequests;

    private const PATH = '/api/v1/memberships/participation';

    public function testTheMinutesOfThePreviousAndOfTheCurrentCycleAreSummed(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aStartedMembership(7001);
        $bounds = $this->bounds($membership);
        $this->aShift($membership, (clone $bounds['previousStart'])->modify('+1 day 09:00'), 120);
        $this->aShift($membership, (clone $bounds['previousStart'])->modify('+2 days 09:00'), 60);
        $this->aShift($membership, (clone $bounds['start'])->setTime(0, 0), 30); // already over (but just after midnight)
        $this->aShift($membership, (new \DateTime('now'))->modify('+1 hour'), 60);
        $this->aShift($membership, (clone $bounds['start'])->modify('-50 days'), 999); // too old, not counted

        $body = $this->get($client, $token, self::PATH);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $item = $this->itemOf($body, 7001);
        $this->assertSame(['state' => 'counted', 'minutes' => 180], $item['previous']);
        $this->assertSame(['doneMinutes' => 30, 'plannedMinutes' => 60], $item['current']);
        $this->assertFalse($item['frozen']);
        $this->assertSame(['memberNumber', 'frozen', 'previous', 'current'], array_keys($item), 'No name, no personal data');
    }

    public function testAMembershipInItsFirstCycleHasNoPreviousCycle(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aStartedMembership(7002, 'start');

        $body = $this->get($client, $token, self::PATH);

        $this->assertSame(['state' => 'none', 'minutes' => 0], $this->itemOf($body, 7002)['previous']);
        $this->assertSame(['doneMinutes' => 0, 'plannedMinutes' => 0], $this->itemOf($body, 7002)['current']);
    }

    public function testAFrozenPreviousCycleIsTold(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aStartedMembership(7003);
        $log = new TimeLog();
        $log->setMembership($membership);
        $log->setTime(0);
        $log->setType(TimeLog::TYPE_CYCLE_END_FROZEN);
        static::persist($log);

        $body = $this->get($client, $token, self::PATH);

        $this->assertSame(['state' => 'frozen', 'minutes' => 0], $this->itemOf($body, 7003)['previous']);
    }

    public function testTheWithdrawnAndTheMembershipsWithoutShiftAreLeftOut(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        static::persist(MembershipBuilder::aMembership()->withMemberNumber(7004)->withdrawn()->withFirstShiftDate(new \DateTime('-100 days'))->withBeneficiary(BeneficiaryBuilder::aBeneficiary())->build());
        static::persist(MembershipBuilder::aMembership()->withMemberNumber(7005)->withBeneficiary(BeneficiaryBuilder::aBeneficiary())->build());
        $this->aStartedMembership(7006, 'previous', true);

        $body = $this->get($client, $token, self::PATH);

        $numbers = array_column($body['items'], 'memberNumber');
        $this->assertNotContains(7004, $numbers);
        $this->assertNotContains(7005, $numbers);
        $this->assertTrue($this->itemOf($body, 7006)['frozen']);
    }

    public function testThePagesSliceTheResult(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $this->aStartedMembership(7007);
        $this->aStartedMembership(7008);

        $body = $this->get($client, $token, self::PATH, ['limit' => '1', 'page' => '1']);

        $this->assertCount(1, $body['items'], json_encode($body));
        $this->assertSame(1, $body['limit']);
        $this->assertGreaterThanOrEqual(2, $body['total']);
        $this->get($client, $token, self::PATH, ['limit' => '0']);
        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testWithoutTheUserViewerRoleTheRouteIsRefused(): void
    {
        $client = static::createClient();
        $this->get($client, $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER')), self::PATH);
        $this->assertSame(403, $client->getResponse()->getStatusCode());

        $client->request('GET', self::PATH);
        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    /**
     * @param string $firstShift "previous": the first shift date is in the cycle before the previous one
     *                           (the previous cycle exists); "start": at the start of the current cycle
     */
    private function aStartedMembership(int $number, string $firstShift = 'previous', bool $frozen = false): Membership
    {
        $probe = MembershipBuilder::aMembership()->withMemberNumber($number)->frozen($frozen)->withFirstShiftDate(new \DateTime('now'))
            ->withBeneficiary(BeneficiaryBuilder::aBeneficiary())->build()
        ;
        $bounds = $this->bounds($probe);
        $date = 'start' === $firstShift ? clone $bounds['start'] : (clone $bounds['previousStart'])->modify('-28 days');
        $probe->setFirstShiftDate($date);

        return static::persist($probe);
    }

    /**
     * @return array{previousStart: \DateTime, start: \DateTime, end: \DateTime}
     */
    private function bounds(Membership $membership): array
    {
        /** @var MembershipService $service */
        $service = static::getContainer()->get(MembershipService::class);

        return [
            'previousStart' => $service->getStartOfCycle($membership, -1),
            'start' => $service->getStartOfCycle($membership, 0),
            'end' => $service->getEndOfCycle($membership, 0),
        ];
    }

    private function aShift(Membership $membership, \DateTime $start, int $minutes): void
    {
        $shift = ShiftBuilder::aShift()->bookedBy($membership->getMainBeneficiary())->startingAt($start)->lasting($minutes)->build();
        static::persist($shift->getJob(), $shift);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function itemOf(array $body, int $memberNumber): array
    {
        foreach ($body['items'] as $item) {
            if ($item['memberNumber'] === $memberNumber) {
                return $item;
            }
        }
        $this->fail('Member ' . $memberNumber . ' is not in the answer.');
    }
}
