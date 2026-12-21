<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\PersistsEntities;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * Base class for functional tests that need database fixtures and login helpers.
 *
 * Extends DatabasePrimer (which handles DB purge and fixture loading)
 * and adds shared helper methods used across functional test classes.
 *
 * @internal
 */
class FunctionalTestCase extends DatabasePrimer
{
    use PersistsEntities;

    /** Firewall the application's pages sit behind (config/packages/security.yaml). */
    private const FIREWALL = 'main';

    /**
     * Logs in through the login form, as a user would.
     *
     * Use it to test the login itself; elsewhere createAuthenticatedClient()
     * is faster and does not depend on the form.
     *
     * @return KernelBrowser
     */
    protected function loginAs(string $username, string $password = 'password')
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        $form = $crawler->selectButton('_submit')->form([
            '_username' => $username,
            '_password' => $password,
        ]);
        $client->submit($form);

        return $client;
    }

    /**
     * A client already logged in as the given user, without going through the
     * login form.
     *
     * @param string|User $user a User, or the username or email of one in the database
     */
    protected static function createAuthenticatedClient($user): KernelBrowser
    {
        $client = static::createClient();
        static::logIn($client, $user);

        return $client;
    }

    /**
     * Logs the client in as the given user without going through the login
     * form: a security token for the user is stored in a session, and the
     * client gets the cookie of that session.
     *
     * KernelBrowser::loginUser() is not used: it also sets the token in the
     * token storage of the first request, whatever the firewall, so a stateless
     * firewall (the API) would let the client in although a session cookie
     * must not open it.
     *
     * The token carries the user's roles as they are now: change them before
     * logging in, not after. No login event fires, so listeners on it (the
     * last-login date for one) do not run.
     *
     * @param string|User $user a User, or the username or email of one in the database
     */
    protected static function logIn(KernelBrowser $client, $user): void
    {
        if (!$user instanceof User) {
            $username = $user;
            $user = $client->getContainer()->get('fos_user.user_manager')->findUserByUsernameOrEmail($username);
            if (!$user instanceof User) {
                throw new \InvalidArgumentException(sprintf('No user "%s" in the test database.', $username));
            }
        }

        $token = new UsernamePasswordToken($user, self::FIREWALL, $user->getRoles());

        $session = $client->getContainer()->get('session.factory')->createSession();
        $session->set('_security_' . self::FIREWALL, serialize($token));
        $session->save();

        $client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
    }

    /**
     * A valid CSRF token for the given token id, stored in the session the
     * client's next request will use (the one of its session cookie, created
     * when the client has none).
     *
     * The session is rebuilt from the cookie and put on a request pushed on the
     * request stack: the token manager reads the session of the current request.
     */
    protected static function issueCsrfToken(KernelBrowser $client, string $tokenId): string
    {
        $container = $client->getContainer();
        $session = $container->get('session.factory')->createSession();
        $cookie = $client->getCookieJar()->get($session->getName());
        if (null !== $cookie) {
            $session->setId($cookie->getValue());
        }
        $session->start();
        if (null === $cookie) {
            $client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
        }

        $request = new Request();
        $request->setSession($session);
        $requestStack = $container->get('request_stack');
        $requestStack->push($request);

        try {
            $token = $container->get('security.csrf.token_manager')->getToken($tokenId)->getValue();
            $session->save();
        } finally {
            $requestStack->pop();
        }

        return $token;
    }
}
