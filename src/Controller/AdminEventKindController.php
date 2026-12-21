<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\EventKind;
use App\Form\EventKindType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\Form\FormInterface;

/**
 * AdminEventKind controller.
 *
 * @Route("admin/events/kinds")
 */
class AdminEventKindController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Lists all event kinds.
     *
     * @Route("/", name="admin_event_kind_list", methods={"GET"})
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    public function listAction()
    {
        $em = $this->entityManager;

        $eventKinds = $em->getRepository(EventKind::class)->findAll();

        return $this->render('admin/event/kind/list.html.twig', [
            'eventKinds' => $eventKinds,
        ]);
    }

    /**
     * Add new event kind.
     *
     * @Route("/new", name="admin_event_kind_new", methods={"GET","POST"})
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    public function newAction(Request $request)
    {
        $em = $this->entityManager;

        $eventKind = new EventKind();
        $form = $this->createForm(EventKindType::class, $eventKind);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($eventKind);
            $em->flush();

            $this->addFlash('success', 'Le type d\'événement a bien été créé !');

            return $this->redirectToRoute('admin_event_kind_list');
        }

        return $this->render('admin/event/kind/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Edit event kind.
     *
     * @Route("/{id}/edit", name="admin_event_kind_edit", methods={"GET","POST"})
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    public function editAction(Request $request, EventKind $eventKind)
    {
        $em = $this->entityManager;

        $form = $this->createForm(EventKindType::class, $eventKind);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($eventKind);
            $em->flush();

            $this->addFlash('success', 'Le type d\'événement a bien été édité !');

            return $this->redirectToRoute('admin_event_kind_list');
        }

        return $this->render('admin/event/kind/edit.html.twig', [
            'form' => $form->createView(),
            'eventKind' => $eventKind,
            'delete_form' => $this->getDeleteForm($eventKind)->createView(),
        ]);
    }

    /**
     * Delete event kind.
     *
     * @Route("/{id}", name="admin_event_kind_delete", methods={"DELETE"})
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    public function deleteAction(Request $request, EventKind $eventKind)
    {
        $em = $this->entityManager;

        $form = $this->getDeleteForm($eventKind);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->remove($eventKind);
            $em->flush();

            $this->addFlash('success', 'Le type d\'événement a bien été supprimé !');
        }

        return $this->redirectToRoute('admin_event_kind_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(EventKind $eventKind)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('admin_event_kind_delete', ['id' => $eventKind->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }
}
