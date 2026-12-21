<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\OpeningHourKind;
use App\Form\OpeningHourKindType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\Form\FormInterface;

/**
 * AdminOpeningHourKind controller.
 */
#[Route(path: 'admin/openinghours/kinds')]
class AdminOpeningHourKindController extends AbstractController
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
     * Lists all opening hour kinds.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/', name: 'admin_openinghour_kind_list', methods: ['GET'])]
    public function listAction()
    {
        $em = $this->entityManager;

        $openingHourKinds = $em->getRepository(OpeningHourKind::class)->findAll();

        return $this->render('admin/openinghour/kind/list.html.twig', [
            'openingHourKinds' => $openingHourKinds,
        ]);
    }

    /**
     * Add new opening hour kind.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/new', name: 'admin_openinghour_kind_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request)
    {
        $em = $this->entityManager;
        $current_user = $this->getUser();

        $openingHourKind = new OpeningHourKind();
        $form = $this->createForm(OpeningHourKindType::class, $openingHourKind);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $openingHourKind->setCreatedBy($current_user);
            $em->persist($openingHourKind);
            $em->flush();

            $this->addFlash('success', 'Le type d\'horaire d\'ouverture a bien été créé !');

            return $this->redirectToRoute('admin_openinghour_kind_list');
        }

        return $this->render('admin/openinghour/kind/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Edit opening hour kind.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/{id}/edit', name: 'admin_openinghour_kind_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, OpeningHourKind $openingHourKind)
    {
        $em = $this->entityManager;
        $current_user = $this->getUser();

        $form = $this->createForm(OpeningHourKindType::class, $openingHourKind);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $openingHourKind->setUpdatedBy($current_user);
            $em->persist($openingHourKind);
            $em->flush();

            $this->addFlash('success', 'Le type d\'horaire d\'ouverture a bien été édité !');

            return $this->redirectToRoute('admin_openinghour_kind_list');
        }

        return $this->render('admin/openinghour/kind/edit.html.twig', [
            'form' => $form->createView(),
            'openingHourKind' => $openingHourKind,
            'delete_form' => $this->getDeleteForm($openingHourKind)->createView(),
        ]);
    }

    /**
     * Delete opening hour kind.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/{id}', name: 'admin_openinghour_kind_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, OpeningHourKind $openingHourKind)
    {
        $em = $this->entityManager;

        $form = $this->getDeleteForm($openingHourKind);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->remove($openingHourKind);
            $em->flush();

            $this->addFlash('success', 'Le type d\'horaire d\'ouverture a bien été supprimé !');
        }

        return $this->redirectToRoute('admin_openinghour_kind_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(OpeningHourKind $openingHourKind)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('admin_openinghour_kind_delete', ['id' => $openingHourKind->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }
}
