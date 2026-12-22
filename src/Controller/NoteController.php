<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Membership;
use App\Entity\Note;
use App\Form\NoteType;
use Symfony\Component\Form\Form;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\FormInterface;

/**
 * Note controller.
 */
#[Route(path: 'note')]
class NoteController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    /**
     * @var RequestStack
     */
    private $requestStack;

    public function __construct(EntityManagerInterface $entityManager, RequestStack $requestStack)
    {
        $this->entityManager = $entityManager;
        $this->requestStack = $requestStack;
    }

    private $_current_app_user;

    public function getCurrentAppUser()
    {
        if (!$this->_current_app_user) {
            $this->_current_app_user = $this->getUser();
        }

        return $this->_current_app_user;
    }

    /**
     * reply to a note.
     */
    #[IsGranted('ROLE_USER_VIEWER')]
    #[Route(path: '/note/{id}/reply', name: 'note_reply', methods: ['POST'])]
    public function noteReplyAction(Request $request, Note $note, #[CurrentUser] User $current_user)
    {
        $new_note = new Note();
        $new_note->setParent($note);
        $new_note->setAuthor($current_user);
        $new_note->setSubject($note->getSubject());

        $note_form = $this->createForm(NoteType::class, $new_note);
        $note_form->handleRequest($request);

        if ($note_form->isSubmitted() && $note_form->isValid()) {
            $em = $this->entityManager;
            $em->persist($new_note);
            $em->flush();
            if ($new_note->getSubject()) {
                $this->addFlash('success', 'réponse enregistrée');

                return $this->redirectToShow($note->getSubject());
            }
            $this->addFlash('success', 'Post-it réponse enregistré');
        }

        return $this->redirectToRoute('user_office_tools');
    }

    /**
     * edit a note.
     */
    #[Route(path: '/note/{id}/edit', name: 'note_edit', methods: ['GET', 'POST'])]
    public function noteEditAction(Request $request, Note $note)
    {
        $this->denyAccessUnlessGranted('edit', $note);

        $note_form = $this->createForm(NoteType::class, $note);
        $note_form->handleRequest($request);

        if ($note_form->isSubmitted() && $note_form->isValid()) {
            $em = $this->entityManager;
            $em->persist($note);
            $em->flush();
            if ($note->getSubject()) {
                $this->addFlash('success', 'note éditée');

                return $this->redirectToShow($note->getSubject());
            }
            $this->addFlash('success', 'Post-it édité');
        }

        return $this->redirectToRoute('user_office_tools');
    }

    /**
     * Creates a form to delete a note entity.
     *
     * @param Note $note the note entity
     *
     * @return FormInterface The form
     */
    private function createNoteDeleteForm(Note $note)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('note_delete', ['id' => $note->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }

    /**
     * Delete a note.
     */
    #[Route(path: '/note/{id}', name: 'note_delete', methods: ['DELETE'])]
    public function deleteNoteAction(Request $request, Note $note)
    {
        $this->denyAccessUnlessGranted('delete', $note);

        $form = $this->createNoteDeleteForm($note);
        $form->handleRequest($request);

        $member = $note->getSubject();

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($note);
            $em->flush();
            $this->addFlash('success', 'la note a bien été supprimée');
        }

        if ($member) {
            return $this->redirectToShow($member);
        }

        return $this->redirectToRoute('user_office_tools');
    }

    private function redirectToShow(Membership $member)
    {
        $user = $member->getMainBeneficiary()->getUser(); // FIXME
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('member_show', ['member_number' => $member->getMemberNumber()]);
        }

        return $this->redirectToRoute('member_show', ['member_number' => $member->getMemberNumber(), 'token' => $user->getTmpToken($this->requestStack->getSession()->get('token_key') . $this->getCurrentAppUser()->getUsername())]);
    }
}
