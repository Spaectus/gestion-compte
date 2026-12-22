<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\ShiftExemption;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Admin Shiftexemption controller.
 */
#[Route(path: 'admin/shifts/exemptions')]
class AdminShiftExemptionController extends AbstractController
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
     * Lists all shiftExemption entities.
     */
    #[IsGranted('ROLE_ADMIN')]
    #[Route(path: '/', name: 'admin_shiftexemption_index', methods: ['GET'])]
    public function indexAction(Request $request)
    {
        $em = $this->entityManager;

        $shiftExemptions = $em->getRepository(ShiftExemption::class)->findAll();

        return $this->render('admin/shiftexemption/index.html.twig', [
            'shiftExemptions' => $shiftExemptions,
        ]);
    }

    /**
     * Creates a new shiftExemption entity.
     */
    #[IsGranted('ROLE_ADMIN')]
    #[Route(path: '/new', name: 'admin_shiftexemption_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request)
    {
        $em = $this->entityManager;

        $shiftExemption = new ShiftExemption();
        $form = $this->createForm('App\Form\ShiftExemptionType', $shiftExemption);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($shiftExemption);
            $em->flush();

            $this->addFlash('success', 'Le nouveau motif d\'exemption a été créé !');

            return $this->redirectToRoute('admin_shiftexemption_index');
        }

        return $this->render('admin/shiftexemption/new.html.twig', [
            'shiftExemption' => $shiftExemption,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Displays a form to edit an existing shiftExemption entity.
     */
    #[IsGranted('ROLE_ADMIN')]
    #[Route(path: '/{id}/edit', name: 'admin_shiftexemption_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, ShiftExemption $shiftExemption)
    {
        $em = $this->entityManager;

        $form = $this->createForm('App\Form\ShiftExemptionType', $shiftExemption);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Le motif d\'exemption a bien été édité !');

            return $this->redirectToRoute('admin_shiftexemption_index');
        }

        return $this->render('admin/shiftexemption/edit.html.twig', [
            'shiftExemption' => $shiftExemption,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Deletes a shiftExemption entity.
     */
    #[IsGranted('ROLE_SUPER_ADMIN')]
    #[Route(path: '/{id}', name: 'admin_shiftexemption_delete', methods: ['DELETE'])]
    #[IsCsrfTokenValid('admin_shiftexemption_delete', tokenKey: '_token')]
    public function deleteAction(ShiftExemption $shiftExemption)
    {
        $em = $this->entityManager;

        // TODO: error 500 if shiftExemption is used in membershipShiftExemption
        $em->remove($shiftExemption);
        $em->flush();
        $this->addFlash('success', 'Le motif d\'exemption bien été supprimé !');

        return $this->redirectToRoute('admin_shiftexemption_index');
    }
}
