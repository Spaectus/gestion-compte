<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Membership;
use App\Entity\Note;
use App\Entity\User;
use App\Tests\Functional\FunctionalTestCase;
use App\Tests\Support\ButtonFormAssertions;
use App\Tests\Support\ShiftScenarios;

/**
 * Deleting a note (a post-it of the office tools, or a note on a member): a
 * form sent as DELETE (through the _method field) with a CSRF token.
 *
 * @internal
 */
class NoteDeleteButtonTest extends FunctionalTestCase
{
    use ButtonFormAssertions;
    use ShiftScenarios;

    public function testDeletingAPostItWithAValidToken(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_USER_MANAGER');
        $id = $this->aNote($manager)->getId();
        static::logIn($client, $manager);

        $client->request('POST', '/note/note/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'note_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/member/office_tools'));
        $this->assertSame(['la note a bien été supprimée'], static::flashes($client)['success'] ?? []);
        $this->assertNull(static::entityManager()->getRepository(Note::class)->find($id));
    }

    public function testDeletingANoteOnAMemberWithAValidTokenSendsBackToTheMember(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_ADMIN');
        $membership = static::aMembership();
        $id = $this->aNote($manager, $membership)->getId();
        static::logIn($client, $manager);

        $client->request('POST', '/note/note/' . $id, ['_method' => 'DELETE', '_token' => static::csrfToken($client, 'note_delete')]);

        $this->assertTrue($client->getResponse()->isRedirect('/member/' . $membership->getMemberNumber() . '/show'));
        $this->assertNull(static::entityManager()->getRepository(Note::class)->find($id));
    }

    /**
     * @dataProvider missingOrForgedTokens
     */
    public function testDeletingANoteWithoutAValidTokenIsForbidden(?string $token): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_USER_MANAGER');
        $id = $this->aNote($manager)->getId();
        static::logIn($client, $manager);

        $client->request('POST', '/note/note/' . $id, static::buttonParameters('DELETE', $token));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
        $this->assertNotNull(static::entityManager()->getRepository(Note::class)->find($id));
    }

    public function testTheOfficeToolsPageOffersTheDeletionOfAPostItAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_USER_MANAGER');
        $id = $this->aNote($manager)->getId();
        static::logIn($client, $manager);
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/office_tools');

        $form = $crawler->filterXPath(sprintf('//form[@id="form_note_delete_%d"]', $id));
        $this->assertCount(1, $form);
        $this->assertSame('/note/note/' . $id, $form->attr('action'));
        $this->assertSame('post', $form->attr('method'));
        $this->assertSame('DELETE', $form->filterXPath('.//input[@name="_method"]')->attr('value'));
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
    }

    public function testTheMemberPageOffersTheDeletionOfANoteAsAFormWithItsToken(): void
    {
        $client = static::createClient();
        $manager = static::aUserWithRole('ROLE_ADMIN');
        $membership = static::aMembership();
        $id = $this->aNote($manager, $membership)->getId();
        static::logIn($client, $manager);
        static::entityManager()->clear();

        $crawler = $client->request('GET', '/member/' . $membership->getMemberNumber() . '/show');

        $form = $crawler->filterXPath(sprintf('//form[@id="form_note_delete_%d"]', $id));
        $this->assertCount(1, $form);
        $this->assertSame('/note/note/' . $id, $form->attr('action'));
        $this->assertSame('DELETE', $form->filterXPath('.//input[@name="_method"]')->attr('value'));
        $this->assertNotEmpty($form->filterXPath('.//input[@name="_token"]')->attr('value'));
    }

    private function aNote(User $author, ?Membership $subject = null): Note
    {
        $note = new Note();
        $note->setText('A note ' . uniqid());
        $note->setAuthor($author);
        $note->setSubject($subject);

        return static::persist($note);
    }
}
