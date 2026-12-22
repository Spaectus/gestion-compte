<?php

namespace App\Tests\Functional\Controller;

use App\Entity\ProcessUpdate;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ButtonFormAssertions;
use App\Tests\Support\ShiftScenarios;

/**
 * The delete buttons shown in the lists (one small form per line, with a CSRF
 * token, sent as DELETE through the _method field).
 *
 * @internal
 */
class ListDeleteButtonsTest extends FunctionalTestCase
{
    use ButtonFormAssertions;
    use ShiftScenarios;

    public function testDeletingAProcessUpdateWithAValidToken(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_PROCESS_MANAGER');
        $id = $this->aProcessUpdate($manager)->getId();
        static::logIn($client, $manager);

        $client->request('POST', '/process/updates/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'process_update_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/process/updates/'));
        $this->assertSame(["l'entrée a bien été supprimée"], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(ProcessUpdate::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingAProcessUpdateWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_PROCESS_MANAGER');
        $id = $this->aProcessUpdate($manager)->getId();
        static::logIn($client, $manager);

        $client->request('POST', '/process/updates/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(ProcessUpdate::class)->find($id));
    }

    public function testTheProcessUpdateListOffersTheDeletionAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_PROCESS_MANAGER');
        $id = $this->aProcessUpdate($manager)->getId();
        static::logIn($client, $manager);
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/process/updates/');

        $this->assertButtonForm($crawler, '/process/updates/' . $id);
    }

    private function aProcessUpdate(User $author): ProcessUpdate
    {
        $update = new ProcessUpdate();
        $update->setTitle('An update');
        $update->setDescription('What changed');
        $update->setDate(new \DateTime());
        $update->setAuthor($author);

        return static::persist($update);
    }
}
