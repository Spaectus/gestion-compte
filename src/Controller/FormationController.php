<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Formation;
use App\Form\FormationType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\Form\FormInterface;

/**
 * Formation controller.
 *
 * @Security("is_granted('ROLE_ADMIN')")
 */
#[Route(path: 'admin/formations')]
class FormationController extends AbstractController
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
     * Formations list.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/', name: 'formation_list', methods: ['GET'])]
    public function indexAction(Request $request)
    {
        $em = $this->entityManager;

        $formations = $em->getRepository(Formation::class)->findAll();

        return $this->render('admin/formation/list.html.twig', ['formations' => $formations]);
    }

    /**
     * Formation new.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/new', name: 'formation_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request)
    {
        $em = $this->entityManager;
        $current_user = $this->getUser();

        $formation = new Formation();

        $form = $this->createForm(FormationType::class, $formation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $formation->setCreatedBy($current_user);

            $em->persist($formation);
            $em->flush();

            $this->addFlash('success', 'La nouvelle formation a bien été créée !');

            return $this->redirectToRoute('formation_list');
        }

        return $this->render('admin/formation/new.html.twig', [
            'formation' => $formation,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Formation edit.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/{id}/edit', name: 'formation_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, Formation $formation)
    {

        $form = $this->createForm(FormationType::class, $formation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->persist($formation);
            $em->flush();

            $this->addFlash('success', 'La formation a bien été éditée !');

            return $this->redirectToRoute('formation_list');
        }

        return $this->render('admin/formation/edit.html.twig', [
            'formation' => $formation,
            'form' => $form->createView(),
            'delete_form' => $this->getDeleteForm($formation)->createView(),
        ]);
    }

    /**
     * Formation delete.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/{id}', name: 'formation_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, Formation $formation)
    {

        $form = $this->getDeleteForm($formation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($formation);
            $em->flush();

            $this->addFlash('success', 'La formation a bien été supprimée !');
        }

        return $this->redirectToRoute('formation_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(Formation $formation)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('formation_delete', ['id' => $formation->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }
}
