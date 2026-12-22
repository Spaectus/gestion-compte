<?php

namespace App\Tests\Functional\Controller;

use App\Entity\AnonymousBeneficiary;
use App\Entity\Registration;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\UserBuilder;
use App\Tests\Support\ShiftScenarios;

/**
 * The actions on a pre-registration (an invitation not yet followed by a
 * membership): remind its owner by mail, delete it. They change data, so they
 * are POST requests protected by a CSRF token.
 *
 * @internal
 */
class PreUserActionsTest extends FunctionalTestCase
{
    use ShiftScenarios;

    public function testRecallWithAValidTokenSendsTheReminder(): void
    {
        $client = static::createClient();
        $preUser = $this->aPreUser();
        static::logIn($client, $this->aUserWithRole('ROLE_USER_VIEWER'));

        $client->request('POST', '/user/pre_users/' . $preUser->getId() . '/recall', ['_token' => static::csrfToken($client, 'pre_user_recall')], [], ['HTTP_REFERER' => 'http://localhost/user/pre_users']);

        $this->assertTrue($client->getResponse()->isRedirect('http://localhost/user/pre_users'));
        $this->assertSame(['La relance a été envoyée !'], static::flashes($client)['success'] ?? []);
        $this->assertNotNull($this->storedRecallDate($preUser));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testRecallWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $preUser = $this->aPreUser();
        static::logIn($client, $this->aUserWithRole('ROLE_USER_VIEWER'));

        $client->request('POST', '/user/pre_users/' . $preUser->getId() . '/recall', null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNull($this->storedRecallDate($preUser));
    }

    public function testRecallByGetIsNotAllowed(): void
    {
        $client = static::createClient();
        $preUser = $this->aPreUser();
        static::logIn($client, $this->aUserWithRole('ROLE_USER_VIEWER'));

        $client->request('GET', '/user/pre_users/' . $preUser->getId() . '/recall');

        $this->assertSame(405, $client->getResponse()->getStatusCode());
        $this->assertNull($this->storedRecallDate($preUser));
    }

    public function testDeleteWithAValidTokenRemovesThePreRegistration(): void
    {
        $client = static::createClient();
        $preUser = $this->aPreUser();
        $id = $preUser->getId();
        static::logIn($client, $this->aUserWithRole('ROLE_USER_MANAGER'));

        $client->request('POST', '/user/pre_users/' . $id . '/delete', ['_token' => static::csrfToken($client, 'pre_user_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/user/pre_users'));
        $this->assertSame(['La pré-adhésion a bien été supprimée'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(AnonymousBeneficiary::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeleteWithoutAValidTokenIsForbiddenAndChangesNothing(?string $token): void
    {
        $client = static::createClient();
        $preUser = $this->aPreUser();
        static::logIn($client, $this->aUserWithRole('ROLE_USER_MANAGER'));

        $client->request('POST', '/user/pre_users/' . $preUser->getId() . '/delete', null === $token ? [] : ['_token' => $token]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(AnonymousBeneficiary::class)->find($preUser->getId()));
    }

    public function testDeleteByGetIsNotAllowed(): void
    {
        $client = static::createClient();
        $preUser = $this->aPreUser();
        static::logIn($client, $this->aUserWithRole('ROLE_USER_MANAGER'));

        $client->request('GET', '/user/pre_users/' . $preUser->getId() . '/delete');

        $this->assertSame(405, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(AnonymousBeneficiary::class)->find($preUser->getId()));
    }

    /**
     * @return array<string, array{null|string}>
     */
    public static function missingOrForgedTokens(): array
    {
        return ['no token' => [null], 'forged token' => ['not-a-valid-token']];
    }

    /**
     * The recall date as stored (the entity types it as never null).
     */
    private function storedRecallDate(AnonymousBeneficiary $preUser): mixed
    {
        return static::entityManager()->getConnection()->fetchOne('SELECT recall_date FROM anonymous_beneficiary WHERE id = ?', [$preUser->getId()]) ?: null;
    }

    private function aPreUser(): AnonymousBeneficiary
    {
        $registrar = static::persist(MembershipBuilder::aMembership()->build())->getMainBeneficiary()->getUser();
        $preUser = new AnonymousBeneficiary();
        $preUser->setEmail('pre-user-' . uniqid() . '@test.local');
        $preUser->setAmount('25');
        $preUser->setMode((string) Registration::TYPE_CASH);
        $preUser->setRegistrar($registrar);

        return static::persist($preUser);
    }

    private function aUserWithRole(string $role): \App\Entity\User
    {
        return static::persist(UserBuilder::aUser()->withRoles($role)->build());
    }
}
