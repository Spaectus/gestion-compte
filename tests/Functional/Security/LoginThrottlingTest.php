<?php

namespace App\Tests\Functional\Security;

use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\BeneficiaryBuilder;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * The login form counts the failed attempts, per account from one address (5 a
 * minute) and per address (25 a minute): beyond the limit it refuses the
 * password, even the right one, until the window has passed.
 *
 * @internal
 */
class LoginThrottlingTest extends FunctionalTestCase
{
    public function testTheRightPasswordIsRefusedAfterTooManyFailedAttempts(): void
    {
        $client = static::createClient();
        $client->disableReboot(); // the counters of the limiter live in the memory of the kernel
        $user = $this->aUser();

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->submitTheLoginForm($client, $user->getUsername(), 'wrong');
            $this->assertTrue($client->getResponse()->isRedirect(), 'Attempt ' . $attempt);
        }

        $this->submitTheLoginForm($client, $user->getUsername(), 'password');

        $this->assertStringContainsString('/login', (string) $client->getResponse()->headers->get('Location'), 'The right password opened a session after five failures.');
    }

    public function testAnotherAccountFromTheSameAddressCanStillLogIn(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $first = $this->aUser();
        $second = $this->aUser();
        for ($attempt = 1; $attempt <= 6; ++$attempt) {
            $this->submitTheLoginForm($client, $first->getUsername(), 'wrong');
        }

        $this->submitTheLoginForm($client, $second->getUsername(), 'password');

        $this->assertStringNotContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    public function testOneFailureDoesNotPreventTheLogin(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $user = $this->aUser();
        $this->submitTheLoginForm($client, $user->getUsername(), 'wrong');

        $this->submitTheLoginForm($client, $user->getUsername(), 'password');

        $this->assertStringNotContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    private function submitTheLoginForm(KernelBrowser $client, string $username, string $password): void
    {
        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('_submit')->form(['_username' => $username, '_password' => $password]));
    }

    private function aUser(): User
    {
        return static::persist(
            MembershipBuilder::aMembership()
                ->withMainBeneficiary(BeneficiaryBuilder::aBeneficiary()->withUser(UserBuilder::aUser()->withRoles('ROLE_USER')))
                ->build()
        )->getMainBeneficiary()->getUser();
    }
}
