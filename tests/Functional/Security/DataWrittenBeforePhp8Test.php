<?php

namespace App\Tests\Functional\Security;

use App\Entity\AnonymousBeneficiary;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\MembershipBuilder;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\BrowserKit\Cookie;

/**
 * What the members already have on the day the instance moves to PHP 8 and
 * Symfony 7, from the 1.47 or the 2.0: their password, their open session,
 * the links of their mails. The hash and the codes were written by PHP 7.4.33;
 * the sessions are rebuilt in the format Symfony 4.4 wrote.
 *
 * @internal
 */
class DataWrittenBeforePhp8Test extends FunctionalTestCase
{
    /** Hash of PASSWORD, at the cost used in production. */
    private const PASSWORD_HASH = '$2y$13$ajolu95xoPy3hbPghcj3ku4lXPFO7mpGaZG1iI5XW50OH9aYwTM/u';
    private const PASSWORD = 'Mot de passe de 2024 é!';

    /** marie.dupont@example.org, as written in the link of the invitation mail. */
    private const INVITED = 'marie.dupont@example.org';
    private const INVITATION = 'wNjb2cqBydji1OLIr6rmxN/p3Nl85N/J';

    public function testAMemberLogsInWithThePasswordTheyAlreadyHad(): void
    {
        static::createClient();
        $user = $this->aMember();
        static::entityManager()->getConnection()->update('fos_user', ['password' => self::PASSWORD_HASH], ['id' => $user->getId()]);
        static::entityManager()->clear();

        $client = $this->loginAs($user->getUserIdentifier(), 'mauvais mot de passe');
        $this->assertNull($this->loggedInUser($client), 'Another password is refused.');

        $client = $this->loginAs($user->getUserIdentifier(), self::PASSWORD);
        $this->assertSame($user->getId(), $this->loggedInUser($client));
    }

    /**
     * The session of a member holds the security token as Symfony 4.4 wrote
     * it on PHP 7.4 (roles as Role objects, the user written with
     * Serializable): deploying must not log everybody out, nor break the pages.
     */
    public function testASessionOpenedBeforeSymfony7StaysOpen(): void
    {
        $client = static::createClient();
        $user = $this->aMember();

        $this->openSessionWith($client, $this->tokenWrittenBySymfony44('App\Entity\User', $user));
        $client->request('GET', '/booking/');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertSame($user->getId(), $this->loggedInUser($client));
    }

    /**
     * In the 1.47 the user was AppBundle\Entity\User, a class that is gone:
     * these sessions cannot stay open, their owners are asked to log in.
     */
    public function testASessionOpenedInTheVersion147AsksToLogInAgain(): void
    {
        $client = static::createClient();
        $user = $this->aMember();

        $this->openSessionWith($client, $this->tokenWrittenBySymfony44('AppBundle\Entity\User', $user));
        $client->request('GET', '/booking/');
        $this->assertTrue($client->getResponse()->isRedirect('http://localhost/login'));

        $client->request('GET', '/login');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString('name="_password"', $client->getResponse()->getContent());
    }

    /**
     * A "remember me" cookie of Symfony 4.4 is made of the user (class and
     * name), a date and a signature. Symfony 7 signs another content: the
     * cookie logs nobody in and the page is still served.
     *
     * @dataProvider userClassesOfOlderVersions
     */
    public function testARememberMeCookieWrittenBeforeSymfony7IsForgotten(string $class): void
    {
        $client = static::createClient();
        $user = $this->aMember();

        $client->getCookieJar()->set($this->rememberMeCookie($class, $user));
        $client->request('GET', '/');

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertNull($this->loggedInUser($client));
        $this->assertNull($client->getCookieJar()->get('REMEMBERME'), 'The browser drops the cookie.');
    }

    /**
     * @return array<string, array{string}>
     */
    public function userClassesOfOlderVersions(): array
    {
        return [
            'the 2.0 on Symfony 4.4' => ['App\Entity\User'],
            'the 1.47' => ['AppBundle\Entity\User'],
        ];
    }

    public function testAnInvitationAlreadySentStillOpensTheRegistrationForm(): void
    {
        $client = static::createClient();
        $invited = new AnonymousBeneficiary();
        $invited->setEmail(self::INVITED);
        $invited->setAmount('15');
        $invited->setRegistrar($this->aMember());
        static::persist($invited);

        $crawler = $client->request('GET', '/member/new?code=' . urlencode(self::INVITATION));

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertSame([self::INVITED], $crawler->filterXPath('//input[@type="email"]')->extract(['value']));
    }

    private function aMember(): User
    {
        return static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary()->getUser();
    }

    private function loggedInUser(KernelBrowser $client): ?int
    {
        $token = $client->getRequest()->getSession()->get('_security_main');
        if (null === $token) {
            return null;
        }
        $user = unserialize($token)->getUser();

        return $user instanceof User ? $user->getId() : null;
    }

    private function openSessionWith(KernelBrowser $client, string $token): void
    {
        $session = $client->getContainer()->get('session.factory')->createSession();
        $session->set('_security_main', $token);
        $session->save();
        $client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
    }

    /**
     * The cookie as Symfony 4.4 writes and signs it, valid for a day.
     */
    private function rememberMeCookie(string $class, User $user): Cookie
    {
        $expires = time() + 86400;
        $signature = hash_hmac(
            'sha256',
            implode(':', [$class, $user->getUserIdentifier(), $expires, $user->getPassword()]),
            static::getContainer()->getParameter('kernel.secret')
        );
        $value = base64_encode(implode(':', [$class, base64_encode($user->getUserIdentifier()), $expires, $signature]));

        return new Cookie('REMEMBERME', $value, null, '/', 'localhost');
    }

    /**
     * The security token as Symfony 4.4 serialized it on PHP 7.4.33, for this
     * user (frozen: Symfony 7 cannot write it any more).
     */
    private function tokenWrittenBySymfony44(string $class, User $user): string
    {
        $data = serialize([
            $user->getPassword(),
            $user->getSalt(),
            $user->getUsernameCanonical(),
            $user->getUserIdentifier(),
            $user->isEnabled(),
            $user->getId(),
            $user->getEmail(),
            $user->getEmailCanonical(),
        ]);
        $serializedUser = sprintf('C:%d:"%s":%d:{%s}', strlen($class), $class, strlen($data), $data);

        $token = 'O:74:"Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken":3:{i:0;N;i:1;s:4:"main";i:2;a:5:{i:0;s:8:"the user";i:1;b:1;i:2;a:1:{i:0;O:41:"Symfony\Component\Security\Core\Role\Role":1:{s:47:"' . "\0" . 'Symfony\Component\Security\Core\Role\Role' . "\0" . 'role";s:9:"ROLE_USER";}}i:3;a:0:{}i:4;a:1:{i:0;s:9:"ROLE_USER";}}}';

        return str_replace('s:8:"the user";', $serializedUser, $token);
    }
}
