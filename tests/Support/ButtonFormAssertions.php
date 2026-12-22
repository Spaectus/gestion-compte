<?php

namespace App\Tests\Support;

use App\Entity\User;
use App\Tests\Support\Builder\UserBuilder;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Helpers for the tests of the buttons that are small forms with a CSRF token
 * (and a _method field when the route asks for DELETE or PUT).
 *
 * Needs PersistsEntities (FunctionalTestCase uses it).
 *
 * @internal
 */
trait ButtonFormAssertions
{
    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    /**
     * The form posted to $action, with its token, and its _method field when
     * $method is not POST. Returns the form, for further checks.
     */
    protected function assertButtonForm(Crawler $crawler, string $action, string $method = 'DELETE'): Crawler
    {
        $form = $crawler->filterXPath(sprintf('//form[@method="post" and @action="%s"]', $action));
        $this->assertCount(1, $form, sprintf('No form posted to %s.', $action));
        if ('POST' === $method) {
            $this->assertCount(0, $form->filterXPath('.//input[@name="_method"]'));
        } else {
            $this->assertSame($method, $form->filterXPath('.//input[@name="_method"]')->attr('value'));
        }
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
        $this->assertCount(1, $form->filterXPath('.//button[@type="submit"] | .//input[@type="submit"]'));

        return $form;
    }

    /**
     * The parameters of a request that carries the _method field and a token
     * (none when $token is null).
     *
     * @return array<string, string>
     */
    protected static function buttonParameters(string $method, ?string $token): array
    {
        $parameters = 'POST' === $method ? [] : ['_method' => $method];

        return $parameters + (null === $token ? [] : ['_token' => $token]);
    }

    protected static function aUserWithRole(string $role): User
    {
        return static::persist(UserBuilder::aUser()->withRoles($role)->build());
    }

    /**
     * Runs $test with the application in "fly and fixed" mode, which is off in
     * the test environment: the pages built inside $test see it on, for the
     * given entity ("Beneficiary" or "Membership") being the one that flies.
     */
    protected function withFlyAndFixed(callable $test, string $flyingEntity = 'Beneficiary'): void
    {
        $this->withEnvironment(['USE_FLY_AND_FIXED' => 'true', 'FLY_AND_FIXED_ENTITY_FLYING' => $flyingEntity], $test);
    }

    /**
     * Runs $test with the given environment variables, put back as they were after.
     *
     * @param array<string, string> $variables
     */
    private function withEnvironment(array $variables, callable $test): void
    {
        $previous = [];
        foreach ($variables as $name => $value) {
            $previous[$name] = [$_SERVER[$name] ?? null, $_ENV[$name] ?? null, getenv($name)];
            $_SERVER[$name] = $_ENV[$name] = $value;
            putenv($name . '=' . $value);
        }

        try {
            $test();
        } finally {
            foreach ($previous as $name => [$server, $env, $process]) {
                $this->restore($_SERVER, $name, $server);
                $this->restore($_ENV, $name, $env);
                putenv(false === $process ? $name : $name . '=' . $process);
            }
        }
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function restore(array &$variables, string $name, ?string $value): void
    {
        if (null === $value) {
            unset($variables[$name]);
        } else {
            $variables[$name] = $value;
        }
    }
}
