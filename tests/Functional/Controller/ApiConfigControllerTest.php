<?php

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ApiRequests;

/**
 * GET /api/v1/config/cycle: the settings of the cycles, read by the tools of
 * the cooperative with the OAuth bearer token of any user.
 *
 * @internal
 */
class ApiConfigControllerTest extends FunctionalTestCase
{
    use ApiRequests;

    private const PATH = '/api/v1/config/cycle';

    public function testAMemberReadsTheSettingsOfTheCycles(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER'));

        $body = $this->get($client, $token, self::PATH);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $container = static::getContainer();
        $this->assertSame(
            [
                'cycleType' => (string) $container->getParameter('cycle_type'),
                'cycleDays' => $container->get('App\Service\MembershipService')->getCycleDurationInDays(),
                'dueDurationByCycle' => (int) $container->getParameter('due_duration_by_cycle'),
                'minShiftDuration' => (int) $container->getParameter('min_shift_duration'),
            ],
            $body
        );
        $this->assertIsInt($body['cycleDays']);
        $this->assertGreaterThan(0, $body['dueDurationByCycle']);
    }

    public function testWithoutATokenTheApiIsClosed(): void
    {
        $client = static::createClient();

        $client->request('GET', self::PATH);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testTheSessionCookieDoesNotOpenTheApi(): void
    {
        static::createClient();
        $client = static::createAuthenticatedClient($this->aUser('ROLE_USER'));

        $client->request('GET', self::PATH);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }
}
