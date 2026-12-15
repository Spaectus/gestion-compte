<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Membership;
use App\Entity\MembershipShiftExemption;
use App\Entity\ShiftExemption;
use App\Entity\TimeLog;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ApiRequests;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;

/**
 * GET /api/v1/memberships: the situation of the memberships as figures, for
 * the statistics of the tools of the cooperative, called with an OAuth
 * bearer token of a user who may view the users.
 *
 * The database is purged at the start of the class: the memberships are the
 * ones of the test, and the one of the user who calls the API (its number is
 * left out of the comparisons).
 *
 * @internal
 */
class ApiMembershipControllerTest extends FunctionalTestCase
{
    use ApiRequests;

    private const PATH = '/api/v1/memberships';

    public function testAMembershipIsSummarizedAsFigures(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();
        $membership = static::persist(
            MembershipBuilder::aMembership()
                ->withMemberNumber(5001)
                ->withBeneficiary(BeneficiaryBuilder::aBeneficiary())
                ->withFirstShiftDate(new \DateTime('2030-05-02'))
                ->registeredOn(new \DateTime('2030-01-10'), new \DateTime('2031-01-10'))
                ->build()
        );
        $this->aTimeLog($membership, 180, TimeLog::TYPE_SHIFT_VALIDATED);
        $this->aTimeLog($membership, -60, TimeLog::TYPE_CYCLE_END);
        $this->aTimeLog($membership, 500, TimeLog::TYPE_SAVING); // the savings counter is another counter
        $this->aTimeLog($this->aMembership(5002), 999, TimeLog::TYPE_SHIFT_VALIDATED); // another membership

        $body = $this->get($client, $token, self::PATH, ['status' => 'all']);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $item = $this->itemOf($body, 5001);
        $this->assertSame(
            [
                'memberNumber' => 5001,
                'withdrawn' => false,
                'frozen' => false,
                'shiftTimeCount' => 120,
                'firstShiftDate' => '2030-05-02',
                'lastRegistrationDate' => (new \DateTime('2031-01-10'))->format(\DateTime::ATOM),
                'beneficiariesCount' => 2,
            ],
            $item,
            'Savings left out; the most recent registration; no personal data'
        );
        $this->assertSame(
            static::entityManager()->find(Membership::class, $membership->getId())->getShiftTimeCount(),
            $item['shiftTimeCount'],
            'The same figure as the entity computes'
        );
    }

    public function testAMembershipWithoutTimeLogNorFirstShiftIsZeroAndNull(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();
        $this->aMembership(5001);

        $item = $this->itemOf($this->get($client, $token, self::PATH), 5001);

        $this->assertSame(0, $item['shiftTimeCount']);
        $this->assertNull($item['firstShiftDate']);
    }

    public function testTheStatusSelectsTheMemberships(): void
    {
        $client = static::createClient();
        [$token, $viewerNumber] = $this->aViewer();
        $this->aMembership(5001);
        $this->aMembership(5002, false, true);
        $this->aMembership(5003, true);
        $this->aMembership(5004, true, true);

        $numbers = function (array $query) use ($client, $token, $viewerNumber) {
            return array_values(array_diff(
                array_column($this->get($client, $token, self::PATH, $query)['items'], 'memberNumber'),
                [$viewerNumber]
            ));
        };

        $this->assertSame([5001, 5002], $numbers([]), 'Active is the default: not withdrawn');
        $this->assertSame([5001, 5002], $numbers(['status' => 'active']));
        $this->assertSame([5003, 5004], $numbers(['status' => 'withdrawn']));
        $this->assertSame([5002], $numbers(['status' => 'frozen']), 'Frozen: not withdrawn and frozen');
        $this->assertSame([5001, 5002, 5003, 5004], $numbers(['status' => 'all']));
    }

    public function testTheMembershipsComeByMemberNumber(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();
        $this->aMembership(5003);
        $this->aMembership(5001);
        $this->aMembership(5002);

        $numbers = array_column($this->get($client, $token, self::PATH)['items'], 'memberNumber');

        $sorted = $numbers;
        sort($sorted);
        $this->assertSame($sorted, $numbers);
    }

    public function testThePagesSliceTheMembershipsAndTheTotalCountsThemAll(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();
        foreach ([5001, 5002, 5003] as $number) {
            $this->aMembership($number);
        }
        $query = ['limit' => '2'];

        $page1 = $this->get($client, $token, self::PATH, $query);
        $page2 = $this->get($client, $token, self::PATH, $query + ['page' => '2']);

        $this->assertSame(4, $page1['total'], 'Three memberships and the one of the caller');
        $this->assertCount(2, $page1['items']);
        $this->assertCount(2, $page2['items']);
        $this->assertSame(2, $page2['page']);
        $this->assertSame([], array_intersect(array_column($page1['items'], 'memberNumber'), array_column($page2['items'], 'memberNumber')));
    }

    /**
     * @dataProvider invalidQueries
     *
     * @param array<string, string> $query
     */
    public function testAnInvalidQueryIsRefused(array $query): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();

        $body = $this->get($client, $token, self::PATH, $query);

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $this->assertSame('invalid_parameter', $body['error']['code']);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public function invalidQueries(): array
    {
        return [
            'unknown status' => [['status' => 'everyone']],
            'empty status' => [['status' => '']],
            'page zero' => [['page' => '0']],
            'limit too high' => [['limit' => '501']],
        ];
    }

    /**
     * @dataProvider rolesWithoutTheRight
     */
    public function testAUserWithoutTheRightToViewUsersIsRefused(string $role): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser($role));

        $this->get($client, $token, self::PATH);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, array{string}>
     */
    public function rolesWithoutTheRight(): array
    {
        return ['member' => ['ROLE_USER'], 'shift manager' => ['ROLE_SHIFT_MANAGER']];
    }

    public function testWithoutATokenTheApiIsClosed(): void
    {
        $client = static::createClient();

        $client->request('GET', self::PATH);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testOneMembershipIsDescribedWithItsBeneficiariesAndCycles(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();
        $membership = static::persist(
            MembershipBuilder::aMembership()
                ->withMemberNumber(5101)
                ->withBeneficiary(BeneficiaryBuilder::aBeneficiary())
                ->withFirstShiftDate(new \DateTime('2030-05-02'))
                ->build()
        );
        $this->aTimeLog($membership, 120, TimeLog::TYPE_SHIFT_VALIDATED);
        $main = $membership->getMainBeneficiary();

        $body = $this->get($client, $token, self::PATH . '/5101');

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $this->assertSame(5101, $body['memberNumber']);
        $this->assertSame(120, $body['shiftTimeCount']);
        $this->assertSame(2, $body['beneficiariesCount']);
        $this->assertCount(2, $body['beneficiaries']);
        $this->assertSame(
            ['id' => $main->getId(), 'firstname' => $main->getFirstname(), 'lastname' => $main->getLastname()],
            $body['beneficiaries'][0],
            'The main beneficiary first, names only'
        );
        foreach (['previous', 'current'] as $cycle) {
            $this->assertNotFalse(\DateTime::createFromFormat(\DateTime::ATOM, $body['cycles'][$cycle]['start']));
            $this->assertNotFalse(\DateTime::createFromFormat(\DateTime::ATOM, $body['cycles'][$cycle]['end']));
        }
        $this->assertSame(
            (new \DateTime($body['cycles']['previous']['end']))->modify('+1 second')->format(\DateTime::ATOM),
            $body['cycles']['current']['start'],
            'The current cycle begins when the previous one ends'
        );
    }

    public function testTheExemptionsOfTheCyclesAreGivenWithoutTheirReason(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();
        $membership = static::persist(
            MembershipBuilder::aMembership()->withMemberNumber(5111)->withFirstShiftDate(new \DateTime('2020-01-06'))->build()
        );
        $kind = static::persist((new ShiftExemption())->setName('Exemption de test 5111'));
        $this->anExemption($membership, $kind, '-2 years', '-1 year');  // long over: left out
        $this->anExemption($membership, $kind, '+40 days', '+60 days');
        $this->anExemption($membership, $kind, '-10 days', '+20 days');

        $body = $this->get($client, $token, self::PATH . '/5111');

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $this->assertSame(
            [
                ['start' => (new \DateTime('-10 days'))->format('Y-m-d'), 'end' => (new \DateTime('+20 days'))->format('Y-m-d')],
                ['start' => (new \DateTime('+40 days'))->format('Y-m-d'), 'end' => (new \DateTime('+60 days'))->format('Y-m-d')],
            ],
            $body['exemptions'],
            'The ones that matter for the cycles, by start date, and only the dates'
        );
    }

    public function testAMembershipWithoutExemptionHasAnEmptyList(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();
        static::persist(MembershipBuilder::aMembership()->withMemberNumber(5112)->build());

        $this->assertSame([], $this->get($client, $token, self::PATH . '/5112')['exemptions']);
    }

    public function testAnUnknownMembershipIs404(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();

        $body = $this->get($client, $token, self::PATH . '/999999');

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $this->assertSame('membership_not_found', $body['error']['code']);
    }

    public function testAHugeMemberNumberIs404NotAnError(): void
    {
        $client = static::createClient();
        [$token] = $this->aViewer();

        $this->get($client, $token, self::PATH . '/99999999999999999999999');

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testWithoutTheRightOneMembershipIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));

        $this->get($client, $token, self::PATH . '/1');

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testTheSessionCookieDoesNotOpenTheApi(): void
    {
        static::createClient();
        $client = static::createAuthenticatedClient($this->aUser('ROLE_USER_VIEWER'));

        $client->request('GET', self::PATH);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    /**
     * A user who views the users, with its token and its member number.
     *
     * @return array{string, int}
     */
    private function aViewer(): array
    {
        $user = $this->aUser('ROLE_USER_VIEWER');

        return [$this->aTokenFor($user), (int) $user->getBeneficiary()->getMembership()->getMemberNumber()];
    }

    private function aMembership(int $memberNumber, bool $withdrawn = false, bool $frozen = false): Membership
    {
        return static::persist(MembershipBuilder::aMembership()->withMemberNumber($memberNumber)->withdrawn($withdrawn)->frozen($frozen)->build());
    }

    private function anExemption(Membership $membership, ShiftExemption $kind, string $start, string $end): void
    {
        $exemption = new MembershipShiftExemption();
        $exemption->setMembership($membership);
        $exemption->setShiftExemption($kind);
        $exemption->setDescription('Motif privé');
        $exemption->setStart(new \DateTime($start));
        $exemption->setEnd(new \DateTime($end));
        static::persist($exemption);
    }

    private function aTimeLog(Membership $membership, int $time, int $type): TimeLog
    {
        $timeLog = new TimeLog();
        $timeLog->setMembership($membership);
        $timeLog->setTime($time);
        $timeLog->setType($type);
        $timeLog->setDescription('test');

        return static::persist($timeLog);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function itemOf(array $body, int $memberNumber): array
    {
        foreach ($body['items'] as $item) {
            if ($memberNumber === $item['memberNumber']) {
                return $item;
            }
        }

        $this->fail('No membership ' . $memberNumber . ' in the answer');
    }
}
