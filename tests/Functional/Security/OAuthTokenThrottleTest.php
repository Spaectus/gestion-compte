<?php

namespace App\Tests\Functional\Security;

use App\Entity\Client;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\OAuthTokens;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * The password grant gives a token for a login and a password: the attempts
 * are counted, per account and address (5 a minute), and per address (60 a
 * minute), or a program could try passwords one after the other.
 *
 * @internal
 */
class OAuthTokenThrottleTest extends FunctionalTestCase
{
    use OAuthTokens;

    public function testTheAttemptsOnOneAccountAreRefusedAfterTheLimit(): void
    {
        $client = static::createClient();
        $client->disableReboot(); // the counters of the limiter live in the memory of the kernel
        $oauthClient = static::anOauthClient(['password']);
        $user = $this->aUser();

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->askForAToken($client, $oauthClient, $user->getUsername(), 'wrong');
            $this->assertSame(400, $client->getResponse()->getStatusCode(), 'A wrong password is refused, attempt ' . $attempt . '.');
        }

        $this->askForAToken($client, $oauthClient, $user->getUsername(), 'wrong');
        $this->assertSame(429, $client->getResponse()->getStatusCode());
        $this->assertGreaterThan(0, (int) $client->getResponse()->headers->get('Retry-After'));
        $this->assertSame('too_many_requests', json_decode((string) $client->getResponse()->getContent(), true)['error']);
    }

    public function testTheRightPasswordIsRefusedOnceTheLimitIsReached(): void
    {
        $client = static::createClient();
        $client->disableReboot(); // the counters of the limiter live in the memory of the kernel
        $oauthClient = static::anOauthClient(['password']);
        $user = $this->aUser();
        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->askForAToken($client, $oauthClient, $user->getUsername(), 'wrong');
        }

        $this->askForAToken($client, $oauthClient, $user->getUsername(), 'password');

        $this->assertSame(429, $client->getResponse()->getStatusCode());
    }

    public function testAnotherAccountOfTheSameAddressIsNotAffected(): void
    {
        $client = static::createClient();
        $client->disableReboot(); // the counters of the limiter live in the memory of the kernel
        $oauthClient = static::anOauthClient(['password']);
        $first = $this->aUser();
        $second = $this->aUser();
        for ($attempt = 1; $attempt <= 6; ++$attempt) {
            $this->askForAToken($client, $oauthClient, $first->getUsername(), 'wrong');
        }
        $this->assertSame(429, $client->getResponse()->getStatusCode());

        $this->askForAToken($client, $oauthClient, $second->getUsername(), 'password');

        $this->assertSame(200, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
    }

    public function testTheOtherGrantsAreNotCounted(): void
    {
        $client = static::createClient();
        $client->disableReboot(); // the counters of the limiter live in the memory of the kernel
        $oauthClient = static::anOauthClient(['client_credentials']);

        for ($attempt = 1; $attempt <= 8; ++$attempt) {
            $client->request('POST', '/oauth/v2/token', [
                'grant_type' => 'client_credentials',
                'client_id' => $oauthClient->getIdentifier(),
                'client_secret' => self::CLIENT_SECRET,
            ]);
            $this->assertSame(200, $client->getResponse()->getStatusCode(), 'Attempt ' . $attempt . '.');
        }
    }

    private function aUser(): User
    {
        return static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->withUser(UserBuilder::aUser()->withRoles('ROLE_USER')))
                ->build()
        )->getMainBeneficiary()->getUser();
    }

    private function askForAToken(KernelBrowser $client, Client $oauthClient, string $username, string $password): void
    {
        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'password',
            'client_id' => $oauthClient->getIdentifier(),
            'client_secret' => self::CLIENT_SECRET,
            'username' => $username,
            'password' => $password,
        ]);
    }
}
