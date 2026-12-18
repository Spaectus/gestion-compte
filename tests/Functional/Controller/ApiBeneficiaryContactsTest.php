<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Beneficiary;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ApiRequests;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;

/**
 * GET /api/v1/beneficiaries/contacts?ids=: email and phone, on request.
 *
 * @internal
 */
class ApiBeneficiaryContactsTest extends FunctionalTestCase
{
    use ApiRequests;

    private const PATH = '/api/v1/beneficiaries/contacts';

    public function testTheContactDetailsOfTheBeneficiariesAreGiven(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $one = $this->aBeneficiary('contact1@example.org', '0612345678');
        $two = $this->aBeneficiary('contact2@example.org', null);

        $body = $this->get($client, $token, self::PATH, ['ids' => $one->getId() . ',' . $two->getId() . ',999999999']);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $this->assertSame([
            ['id' => $one->getId(), 'email' => 'contact1@example.org', 'phone' => '0612345678'],
            ['id' => $two->getId(), 'email' => 'contact2@example.org', 'phone' => null],
        ], $body['items'], 'The unknown id is left out');
    }

    /**
     * @dataProvider invalidIds
     *
     * @param mixed $ids
     */
    public function testInvalidIdsAreRefused($ids): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));

        $body = $this->get($client, $token, self::PATH, null === $ids ? [] : ['ids' => $ids]);

        $this->assertSame(400, $client->getResponse()->getStatusCode());
        $this->assertSame('invalid_parameter', $body['error']['code']);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public function invalidIds(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'not a number' => ['1,abc'],
            'a negative id' => ['-1'],
            'an empty item' => ['1,,2'],
            'too many' => [implode(',', range(1, 201))],
        ];
    }

    public function testWithoutTheUserViewerRoleTheContactsAreRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));

        $this->get($client, $token, self::PATH, ['ids' => '1']);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testWithoutATokenTheApiIsClosed(): void
    {
        $client = static::createClient();

        $client->request('GET', self::PATH, ['ids' => '1']);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    private function aBeneficiary(string $email, ?string $phone): Beneficiary
    {
        $beneficiary = BeneficiaryBuilder::aBeneficiary()->withUser(UserBuilder::aUser()->withEmail($email));
        $membership = static::persist(MembershipBuilder::aMembership()->withMainBeneficiary($beneficiary)->build());
        $saved = $membership->getMainBeneficiary();
        $saved->setPhone($phone);
        static::persist($saved);

        return $saved;
    }
}
