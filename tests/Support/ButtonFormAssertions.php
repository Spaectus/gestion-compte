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
}
