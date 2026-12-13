<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Beneficiary;
use App\Entity\Shift;
use App\Entity\TimeLog;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ApiRequests;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\ShiftBuilder;
use App\Tests\Support\ShiftScenarios;

/**
 * POST /api/v1/shifts/{id}/book and /validate: the writes of the API, with
 * the rules and the effects of the application (booker, first shift date,
 * time logs).
 *
 * @internal
 */
class ApiShiftWriteTest extends FunctionalTestCase
{
    use ApiRequests;
    use ShiftScenarios;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        static::loadFixtures(['period']);
    }

    public function testABeneficiaryIsBookedOnAFreeShift(): void
    {
        $client = static::createClient();
        $manager = $this->aUser('ROLE_SHIFT_MANAGER');
        $token = $this->aTokenFor($manager);
        $beneficiary = static::aMembership()->getMainBeneficiary();
        $shift = static::aBookableShift(null, 180);

        $body = $this->post($client, $token, $this->book($shift), ['beneficiaryId' => $beneficiary->getId(), 'fixed' => true]);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $this->assertSame($beneficiary->getId(), $body['shifter']['beneficiaryId']);
        $this->assertTrue($body['fixed']);
        $this->assertNotNull($body['bookedTime']);
        static::entityManager()->clear();
        $saved = static::entityManager()->find(Shift::class, $shift->getId());
        $this->assertSame($manager->getId(), $saved->getBooker()->getId(), 'The user of the token books');
        $this->assertNotNull($saved->getShifter()->getMembership()->getFirstShiftDate(), 'As in the application');
        $logs = $saved->getShifter()->getMembership()->getTimeLogs()->filter(function (TimeLog $log) use ($shift) {
            return TimeLog::TYPE_SHIFT_VALIDATED === $log->getType() && $log->getShift() && $log->getShift()->getId() === $shift->getId();
        });
        $this->assertCount(1, $logs, 'The listener of the application logs the time at the booking');
        $this->assertSame(180, $logs->first()->getTime());
    }

    public function testAnAlreadyBookedShiftIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->bookedBy($this->aBeneficiary()));

        $body = $this->post($client, $token, $this->book($shift), ['beneficiaryId' => $this->aBeneficiary()->getId()]);

        $this->assertSame(409, $client->getResponse()->getStatusCode());
        $this->assertSame('shift_not_bookable', $body['error']['code']);
    }

    public function testALockedShiftIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->locked());

        $body = $this->post($client, $token, $this->book($shift), ['beneficiaryId' => $this->aBeneficiary()->getId()]);

        $this->assertSame(409, $client->getResponse()->getStatusCode());
        $this->assertSame('shift_not_bookable', $body['error']['code']);
    }

    public function testAPastShiftIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->startingAt(new \DateTime('yesterday 09:00')));

        $body = $this->post($client, $token, $this->book($shift), ['beneficiaryId' => $this->aBeneficiary()->getId()]);

        $this->assertSame(409, $client->getResponse()->getStatusCode());
        $this->assertSame('shift_not_bookable', $body['error']['code']);
    }

    public function testAnUnknownShiftOrBeneficiaryIs404(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift();

        $body = $this->post($client, $token, '/api/v1/shifts/999999999/book', ['beneficiaryId' => 1]);
        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $this->assertSame('shift_not_found', $body['error']['code']);

        $body = $this->post($client, $token, $this->book($shift), ['beneficiaryId' => 999999999]);
        $this->assertSame(404, $client->getResponse()->getStatusCode());
        $this->assertSame('beneficiary_not_found', $body['error']['code']);
    }

    /**
     * @dataProvider invalidBookBodies
     *
     * @param array<string, mixed>|string $payload
     */
    public function testAnInvalidBookBodyIsRefused($payload): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift();

        $body = $this->post($client, $token, $this->book($shift), $payload);

        $this->assertSame(422, $client->getResponse()->getStatusCode());
        $this->assertSame('invalid_body', $body['error']['code']);
        static::entityManager()->clear();
        $this->assertNull(static::entityManager()->find(Shift::class, $shift->getId())->getShifter(), 'Nothing was written');
    }

    /**
     * @return array<string, array{mixed}>
     */
    public function invalidBookBodies(): array
    {
        return [
            'not json' => ['not json'],
            'empty' => [''],
            'a list' => ['[1]'],
            'no beneficiary' => [['fixed' => true]],
            'string id' => [['beneficiaryId' => '12']],
            'zero id' => [['beneficiaryId' => 0]],
            'float id' => [['beneficiaryId' => 1.5]],
            'bad fixed' => [['beneficiaryId' => 1, 'fixed' => 'yes']],
        ];
    }

    public function testAShifterIsValidatedAndTheStateIsSaved(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->bookedBy($this->aBeneficiary())->startingAt(new \DateTime('yesterday 09:00')));

        $body = $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => true]);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $this->assertTrue($body['wasCarriedOut']);
        $this->assertTrue((bool) static::reloaded($shift)->getWasCarriedOut());
    }

    public function testAValidatedShiftCanBeInvalidated(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->bookedBy($this->aBeneficiary())->startingAt(new \DateTime('yesterday 09:00')));
        $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => true]);

        $body = $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => false]);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $this->assertFalse($body['wasCarriedOut']);
        $this->assertFalse((bool) static::reloaded($shift)->getWasCarriedOut());
    }

    public function testValidatingTwiceIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->bookedBy($this->aBeneficiary())->startingAt(new \DateTime('yesterday 09:00')));
        $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => true]);

        $body = $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => true]);

        $this->assertSame(409, $client->getResponse()->getStatusCode());
        $this->assertSame('already_validated', $body['error']['code']);
    }

    public function testInvalidatingAShiftNotValidatedIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->bookedBy($this->aBeneficiary())->startingAt(new \DateTime('yesterday 09:00')));

        $body = $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => false]);

        $this->assertSame(409, $client->getResponse()->getStatusCode());
        $this->assertSame('already_invalidated', $body['error']['code']);
    }

    public function testAShiftWithoutShifterCannotBeValidated(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift();

        $body = $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => true]);

        $this->assertSame(409, $client->getResponse()->getStatusCode());
        $this->assertSame('no_shifter', $body['error']['code']);
    }

    public function testAnInvalidValidateBodyOrAnUnknownShiftIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift(ShiftBuilder::aShift()->bookedBy($this->aBeneficiary()));

        foreach ([['wasCarriedOut' => 1], [], 'nope'] as $payload) {
            $body = $this->post($client, $token, $this->validate($shift), $payload);
            $this->assertSame(422, $client->getResponse()->getStatusCode());
            $this->assertSame('invalid_body', $body['error']['code']);
        }
        $body = $this->post($client, $token, '/api/v1/shifts/999999999/validate', ['wasCarriedOut' => true]);
        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    /**
     * @dataProvider roles
     */
    public function testWithoutTheShiftManagerRoleTheWritesAreRefused(string $role): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser($role));
        $shift = $this->aShift(ShiftBuilder::aShift()->bookedBy($this->aBeneficiary()));

        $this->post($client, $token, $this->book($shift), ['beneficiaryId' => 1]);
        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->post($client, $token, $this->validate($shift), ['wasCarriedOut' => true]);
        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, array{string}>
     */
    public function roles(): array
    {
        return ['member' => ['ROLE_USER'], 'user viewer' => ['ROLE_USER_VIEWER']];
    }

    public function testWithoutATokenTheWritesAreClosed(): void
    {
        $client = static::createClient();
        $shift = $this->aShift();

        $client->request('POST', $this->book($shift), [], [], ['CONTENT_TYPE' => 'application/json'], '{"beneficiaryId": 1}');

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testTheWritesAreNotReadable(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));
        $shift = $this->aShift();

        $this->get($client, $token, $this->book($shift));

        $this->assertSame(405, $client->getResponse()->getStatusCode());
    }

    private function book(Shift $shift): string
    {
        return '/api/v1/shifts/' . $shift->getId() . '/book';
    }

    private function validate(Shift $shift): string
    {
        return '/api/v1/shifts/' . $shift->getId() . '/validate';
    }

    private function aShift(?ShiftBuilder $builder = null): Shift
    {
        $shift = ($builder ?? ShiftBuilder::aShift())->build();
        static::persist($shift->getJob(), $shift);

        return $shift;
    }

    private function aBeneficiary(): Beneficiary
    {
        return static::persist(MembershipBuilder::aMembership()->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary())->build())->getMainBeneficiary();
    }
}
