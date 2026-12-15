<?php

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ApiRequests;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Entity\Membership;
use App\Entity\SwipeCard;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * GET /api/v1/beneficiaries?search=: the search for the autocomplete.
 *
 * @internal
 */
class ApiBeneficiaryControllerTest extends FunctionalTestCase
{
    use ApiRequests;

    private const PATH = '/api/v1/beneficiaries';

    public function testAWordMatchesTheBeginningOfTheLastNameFirstNameOrMemberNumber(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $this->aMember(6001, 'Zoelie', 'Quentin');
        $this->aMember(6002, 'Quentine', 'Zorro');
        $this->aMember(6003, 'Autre', 'Personne');

        $this->assertSame([6001, 6002], $this->numbers($client, $token, 'zo'), 'First name or last name, case-insensitive');
        $this->assertSame([6001, 6002], $this->numbers($client, $token, 'quent'));
        $this->assertSame([6003], $this->numbers($client, $token, '6003'));
        $this->assertSame([], $this->numbers($client, $token, 'oelie'), 'Only the beginning of a name');
    }

    public function testEveryWordMustMatch(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $this->aMember(6011, 'Camille', 'Durand');
        $this->aMember(6012, 'Camille', 'Martin');

        $this->assertSame([6011], $this->numbers($client, $token, 'camille dur'));
        $this->assertSame([6011], $this->numbers($client, $token, 'dur cam'), 'In any order');
    }

    public function testTheWildcardsOfLikeAreNotInterpreted(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $this->aMember(6021, 'Camille', 'Durand');

        $this->assertSame([], $this->numbers($client, $token, '%%'));
        $this->assertSame([], $this->numbers($client, $token, '__'));
    }

    public function testAWithdrawnMembershipIsNotFound(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        static::persist(
            MembershipBuilder::aMembership()->withMemberNumber(6031)->withdrawn()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->named('Retiree', 'Gone'))
                ->build()
        );

        $this->assertSame([], $this->numbers($client, $token, 'retiree'));
    }

    public function testAScanOfAnEnabledCardFindsItsBeneficiary(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $this->aCard($this->aMember(6051, 'Camille', 'Badge'), '123456789012', true);
        $this->aCard($this->aMember(6052, 'Autre', 'Badge'), '023456789012', true);

        $this->assertSame([6051], $this->numbers($client, $token, '1234567890128'));
        $this->assertSame([6052], $this->numbers($client, $token, '0234567890129'));
        $this->assertSame([], $this->numbers($client, $token, '234567890129'), '12 digits: the client puts the leading zero back');
        $this->assertSame([], $this->numbers($client, $token, '1234567890129'), 'Wrong check digit');
        $this->assertSame([], $this->numbers($client, $token, '9999999999994'), 'Unknown card');
    }

    public function testADisabledCardOrAWithdrawnMembershipIsNotFound(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $this->aCard($this->aMember(6061, 'Camille', 'Perdue'), '345678901234', false);
        $withdrawn = static::persist(
            MembershipBuilder::aMembership()->withMemberNumber(6062)->withdrawn()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->named('Retiree', 'Badge'))
                ->build()
        );
        $this->aCard($withdrawn, '456789012345', true);

        $this->assertSame([], $this->numbers($client, $token, '3456789012340'));
        $this->assertSame([], $this->numbers($client, $token, '4567890123456'));
    }

    public function testAnItemHasOnlyTheNamesAndTheMemberNumber(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        $membership = $this->aMember(6041, 'Camille', 'Unique');

        $body = $this->get($client, $token, self::PATH, ['search' => 'unique']);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $beneficiary = $membership->getMainBeneficiary();
        $this->assertSame(
            [['id' => $beneficiary->getId(), 'firstname' => $beneficiary->getFirstname(), 'lastname' => $beneficiary->getLastname(), 'memberNumber' => 6041]],
            $body['items'],
            'The member number is an integer, and there is no contact detail'
        );
        $this->assertSame(1, $body['total']);
    }

    public function testThePagesSliceTheResultAndTheTotalCountsItAll(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));
        foreach ([6051, 6052, 6053] as $number) {
            $this->aMember($number, 'Pag' . $number, 'Pagine');
        }

        $page1 = $this->get($client, $token, self::PATH, ['search' => 'pagine', 'limit' => '2']);
        $page2 = $this->get($client, $token, self::PATH, ['search' => 'pagine', 'limit' => '2', 'page' => '2']);

        $this->assertSame(3, $page1['total']);
        $this->assertSame([6051, 6052], array_column($page1['items'], 'memberNumber'), 'By first name for the same last name');
        $this->assertSame([6053], array_column($page2['items'], 'memberNumber'));
    }

    /**
     * @dataProvider invalidQueries
     *
     * @param array<string, string> $query
     */
    public function testAnInvalidQueryIsRefused(array $query): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_USER_VIEWER'));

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
            'no search' => [[]],
            'one character' => [['search' => 'a']],
            'blank' => [['search' => '   ']],
            'bad page' => [['search' => 'camille', 'page' => '0']],
            'limit too high' => [['search' => 'camille', 'limit' => '501']],
        ];
    }

    public function testWithoutTheRightTheSearchIsRefused(): void
    {
        $client = static::createClient();
        $token = $this->aTokenFor($this->aUser('ROLE_SHIFT_MANAGER'));

        $this->get($client, $token, self::PATH, ['search' => 'camille']);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testWithoutATokenTheApiIsClosed(): void
    {
        $client = static::createClient();

        $client->request('GET', self::PATH, ['search' => 'camille']);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    private function aMember(int $number, string $firstname, string $lastname): Membership
    {
        return static::persist(
            MembershipBuilder::aMembership()->withMemberNumber($number)
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->named($firstname, $lastname))
                ->build()
        );
    }

    private function aCard(Membership $membership, string $code, bool $enabled): void
    {
        $card = new SwipeCard();
        $card->setBeneficiary($membership->getMainBeneficiary());
        $card->setCode($code);
        $card->setNumber(1);
        $card->setEnable($enabled);
        static::persist($card);
    }

    /**
     * @return array<int, int> the member numbers found, of the memberships of the test only (6000 and more)
     */
    private function numbers(KernelBrowser $client, string $token, string $search): array
    {
        $numbers = array_column($this->get($client, $token, self::PATH, ['search' => $search])['items'], 'memberNumber');

        return array_values(array_filter($numbers, function ($n) {
            return $n >= 6000;
        }));
    }
}
