<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Code;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\ShiftScenarios;

/**
 * Opening or closing a code from the list of codes: a POST request protected
 * by a CSRF token.
 *
 * @internal
 */
class CodeToggleTest extends FunctionalTestCase
{
    use ShiftScenarios;

    public function testAValidTokenClosesAnOpenCode(): void
    {
        $client = static::createClient();
        $code = $this->aCode(false);
        static::logIn($client, $this->anAdmin());

        $client->request('POST', '/codes/' . $code->getId() . '/toggle', ['_token' => static::csrfToken($client, 'code_toggle')]);

        $this->assertTrue($client->getResponse()->isRedirect('/codes/'));
        $this->assertSame(['Le code a bien été marqué fermé !'], static::flashes($client)['success'] ?? []);
        $this->assertTrue(static::reloaded($code)->getClosed());
    }

    public function testAValidTokenOpensAClosedCode(): void
    {
        $client = static::createClient();
        $code = $this->aCode(true);
        static::logIn($client, $this->anAdmin());

        $client->request('POST', '/codes/' . $code->getId() . '/toggle', ['_token' => static::csrfToken($client, 'code_toggle')]);

        $this->assertSame(['Le code a bien été marqué ouvert !'], static::flashes($client)['success'] ?? []);
        $this->assertFalse(static::reloaded($code)->getClosed());
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $code = $this->aCode(false);
        static::logIn($client, $this->anAdmin());

        $client->request('POST', '/codes/' . $code->getId() . '/toggle', null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertFalse(static::reloaded($code)->getClosed());
    }

    public function testAGetRequestIsNotAllowed(): void
    {
        $client = static::createClient();
        $code = $this->aCode(false);
        static::logIn($client, $this->anAdmin());

        $client->request('GET', '/codes/' . $code->getId() . '/toggle');

        $this->assertSame(405, $client->getResponse()->getStatusCode());
        $this->assertFalse(static::reloaded($code)->getClosed());
    }

    public function testTheListOffersTheToggleAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $open = $this->aCode(false);
        $closed = $this->aCode(true);
        static::logIn($client, $this->anAdmin());

        $crawler = $client->request('GET', '/codes/');

        foreach ([$open, $closed] as $code) {
            $form = $crawler->filterXPath(sprintf('//form[@method="post" and contains(@action, "/codes/%d/toggle")]', $code->getId()));
            $this->assertCount(1, $form, 'One toggle form per code.');
            $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
            $this->assertCount(1, $form->filterXPath('.//button[@type="submit"]'));
        }
    }

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    private function anAdmin(): User
    {
        return static::persist(UserBuilder::aUser()->withRoles('ROLE_ADMIN')->build());
    }

    private function aCode(bool $closed): Code
    {
        $code = new Code();
        $code->setValue((string) random_int(1000, 9999));
        $code->setRegistrar($this->anAdmin());
        $code->setClosed($closed);
        $code->setCreatedAt(new \DateTime('-1 hour'));

        return static::persist($code);
    }
}
