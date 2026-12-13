<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Membership;
use App\Entity\Shift;
use App\Entity\TimeLog;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ApiRequests;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\ShiftBuilder;

/**
 * GET /api/v1/memberships/{memberNumber}/time-logs: the history of the time
 * counter of a member, for the tools of the cooperative, called with an
 * OAuth bearer token of a user who may view the users.
 *
 * The logs are dated in a distant year, so that those of the fixtures never
 * fall in the periods asked for.
 *
 * @internal
 */
class ApiTimeLogControllerTest extends FunctionalTestCase
{
    use ApiRequests;

    private const MEMBER_NUMBER = 4242;
    private const OTHER_MEMBER_NUMBER = 4243;
    private const PATH = '/api/v1/memberships/4242/time-logs';

    public function testAUserViewerReadsTheTimeLogOfAMemberOldestFirst(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aMembership(self::MEMBER_NUMBER);
        $shift = ShiftBuilder::aShift()->build();
        static::persist($shift->getJob(), $shift);
        $cycleEnd = $this->aTimeLog($membership, '2031-03-12 08:00', -180, TimeLog::TYPE_CYCLE_END, 'Fin de cycle');
        $validated = $this->aTimeLog($membership, '2031-03-10 12:00', 180, TimeLog::TYPE_SHIFT_VALIDATED, 'Créneau validé', $shift);
        $this->aTimeLog($this->aMembership(self::OTHER_MEMBER_NUMBER), '2031-03-11 09:00', 60, TimeLog::TYPE_CUSTOM, 'Another member');

        $body = $this->get($client, $token, self::PATH, ['from' => '2031-03-01', 'to' => '2031-03-31']);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $this->assertSame([$validated->getId(), $cycleEnd->getId()], array_column($body['items'], 'id'), 'Oldest first, and only this member');
        $this->assertSame(2, $body['total']);
        $this->assertSame(
            [
                'id' => $validated->getId(),
                'createdAt' => $validated->getCreatedAt()->format(\DateTime::ATOM),
                'time' => 180,
                'type' => TimeLog::TYPE_SHIFT_VALIDATED,
                'description' => 'Créneau validé',
                'shiftId' => $shift->getId(),
            ],
            $body['items'][0]
        );
        $this->assertSame(-180, $body['items'][1]['time'], 'The time is signed');
        $this->assertNull($body['items'][1]['shiftId'], 'A log without shift');
    }

    public function testThePeriodSelectsTheLogsCreatedInIt(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aMembership(self::MEMBER_NUMBER);
        $eve = $this->aTimeLog($membership, '2031-03-09 23:59');
        $midnight = $this->aTimeLog($membership, '2031-03-10 00:00');
        $noon = $this->aTimeLog($membership, '2031-03-10 12:00');
        $nextDay = $this->aTimeLog($membership, '2031-03-11 00:00');
        $range = ['from' => '2031-03-01', 'to' => '2031-03-31'];

        $oneDay = $this->get($client, $token, self::PATH, ['from' => '2031-03-10', 'to' => '2031-03-10']);
        $fromOnly = $this->get($client, $token, self::PATH, ['from' => '2031-03-10T12:00:00']);
        $toOnly = $this->get($client, $token, self::PATH, ['to' => '2031-03-10T00:00:00'] + $range);

        $this->assertSame([$midnight->getId(), $noon->getId()], array_column($oneDay['items'], 'id'), 'A date alone as "to" includes that day');
        $this->assertSame([$noon->getId(), $nextDay->getId()], array_column($fromOnly['items'], 'id'), '"from" is included');
        $this->assertSame([$eve->getId()], array_column($toOnly['items'], 'id'), '"to" is excluded');
    }

    public function testTheTypesNarrowTheSelection(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aMembership(self::MEMBER_NUMBER);
        $custom = $this->aTimeLog($membership, '2031-03-10 08:00', 30, TimeLog::TYPE_CUSTOM);
        $validated = $this->aTimeLog($membership, '2031-03-10 09:00', 180, TimeLog::TYPE_SHIFT_VALIDATED);
        $invalidated = $this->aTimeLog($membership, '2031-03-10 10:00', -180, TimeLog::TYPE_SHIFT_INVALIDATED);
        $this->aTimeLog($membership, '2031-03-10 11:00', 0, TimeLog::TYPE_CYCLE_END);
        $day = ['from' => '2031-03-10', 'to' => '2031-03-10'];

        $one = $this->get($client, $token, self::PATH, $day + ['type' => '1']);
        $two = $this->get($client, $token, self::PATH, $day + ['type' => '1,10']);
        $zero = $this->get($client, $token, self::PATH, $day + ['type' => '0']);

        $this->assertSame([$validated->getId()], array_column($one['items'], 'id'));
        $this->assertSame([$validated->getId(), $invalidated->getId()], array_column($two['items'], 'id'));
        $this->assertSame([$custom->getId()], array_column($zero['items'], 'id'), 'Type 0 (custom) is a type like the others');
    }

    public function testThePagesSliceTheLogsAndTheTotalCountsThemAll(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aMembership(self::MEMBER_NUMBER);
        $first = $this->aTimeLog($membership, '2031-03-10 08:00');
        $second = $this->aTimeLog($membership, '2031-03-10 09:00');
        $third = $this->aTimeLog($membership, '2031-03-10 10:00');
        $query = ['from' => '2031-03-10', 'to' => '2031-03-10', 'limit' => '2'];

        $page1 = $this->get($client, $token, self::PATH, $query);
        $page2 = $this->get($client, $token, self::PATH, $query + ['page' => '2']);

        $this->assertSame([$first->getId(), $second->getId()], array_column($page1['items'], 'id'));
        $this->assertSame([$third->getId()], array_column($page2['items'], 'id'));
        $this->assertSame(3, $page1['total']);
        $this->assertSame(3, $page2['total']);
    }

    /**
     * @dataProvider invalidQueries
     *
     * @param array<string, string> $query
     */
    public function testAnInvalidQueryIsRefusedWithItsReason(array $query, string $code): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $this->aMembership(self::MEMBER_NUMBER);

        $body = $this->get($client, $token, self::PATH, $query);

        $this->assertSame(422, $client->getResponse()->getStatusCode());
        $this->assertSame($code, $body['error']['code']);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public function invalidQueries(): array
    {
        return [
            'from not a date' => [['from' => 'yesterday'], 'invalid_period'],
            'to not a date' => [['to' => '2031-02-30'], 'invalid_period'],
            'empty from' => [['from' => ''], 'invalid_period'],
            'end before start' => [['from' => '2031-03-11', 'to' => '2031-03-10'], 'invalid_period'],
            'type not a number' => [['type' => 'validated'], 'invalid_parameter'],
            'type with a hole' => [['type' => '1,,10'], 'invalid_parameter'],
            'negative type' => [['type' => '-1'], 'invalid_parameter'],
            'page zero' => [['page' => '0'], 'invalid_parameter'],
            'limit too high' => [['limit' => '501'], 'invalid_parameter'],
        ];
    }

    public function testAnUnknownMemberNumberIsNotFound(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));

        $body = $this->get($client, $token, '/api/v1/memberships/999999999/time-logs');

        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $this->assertSame('membership_not_found', $body['error']['code']);
    }

    /**
     * A number too big for an integer is no route (not a TypeError, hence a 500).
     */
    public function testAMemberNumberTooBigForAnIntegerIsNotFound(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));

        $this->get($client, $token, '/api/v1/memberships/99999999999999999999999/time-logs');

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    /**
     * Managing the shifts does not give the right to read the time of the
     * members: that is the role of those who view the users.
     *
     * @dataProvider rolesWithoutTheRight
     */
    public function testAUserWithoutTheRightToViewUsersIsRefused(string $role): void
    {
        $client = static::createClient();
        $this->aMembership(self::MEMBER_NUMBER);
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
        $this->aMembership(self::MEMBER_NUMBER);

        $client->request('GET', self::PATH);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testTheSessionCookieDoesNotOpenTheApi(): void
    {
        static::createClient();
        $this->aMembership(self::MEMBER_NUMBER);
        $client = static::createAuthenticatedClient($this->aUser('ROLE_USER_VIEWER'));

        $client->request('GET', self::PATH);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    private function aMembership(int $memberNumber): Membership
    {
        return static::persist(MembershipBuilder::aMembership()->withMemberNumber($memberNumber)->build());
    }

    private function aTimeLog(Membership $membership, string $createdAt, int $time = 60, int $type = TimeLog::TYPE_CUSTOM, string $description = 'test', ?Shift $shift = null): TimeLog
    {
        $timeLog = new TimeLog();
        $timeLog->setMembership($membership);
        $timeLog->setCreatedAt(new \DateTime($createdAt));
        $timeLog->setTime($time);
        $timeLog->setType($type);
        $timeLog->setDescription($description);
        $timeLog->setShift($shift);

        return static::persist($timeLog);
    }
}
