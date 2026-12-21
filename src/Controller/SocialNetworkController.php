<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\SocialNetwork;
use App\Form\SocialNetworkType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\Form\FormInterface;

/**
 * SocialNetwork controller.
 */
#[Route(path: 'admin/socialnetworks')]
class SocialNetworkController extends AbstractController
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
     * List all social networks.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/', name: 'admin_socialnetwork_list', methods: ['GET'])]
    public function listAction(Request $request)
    {
        $em = $this->entityManager;
        $socialNetworks = $em->getRepository(SocialNetwork::class)->findAll();

        return $this->render('admin/socialnetwork/list.html.twig', [
            'socialNetworks' => $socialNetworks,
        ]);
    }

    /**
     * Add new social network.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/new', name: 'admin_socialnetwork_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request)
    {

        $socialNetwork = new SocialNetwork();

        $form = $this->createForm(SocialNetworkType::class, $socialNetwork);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->persist($socialNetwork);
            $em->flush();

            $this->addFlash('success', 'Le nouveau réseau social a bien été créé !');

            return $this->redirectToRoute('admin_socialnetwork_list');
        }

        return $this->render('admin/socialnetwork/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Edit social network.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/edit/{id}', name: 'admin_socialnetwork_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, SocialNetwork $socialNetwork)
    {

        $form = $this->createForm(SocialNetworkType::class, $socialNetwork);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->persist($socialNetwork);
            $em->flush();

            $this->addFlash('success', 'Le réseau social a bien été édité !');

            return $this->redirectToRoute('admin_socialnetwork_list');
        }

        return $this->render('admin/socialnetwork/edit.html.twig', [
            'form' => $form->createView(),
            'delete_form' => $this->getDeleteForm($socialNetwork)->createView(),
        ]);
    }

    /**
     * Delete social network.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/{id}', name: 'admin_socialnetwork_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, SocialNetwork $socialNetwork)
    {

        $form = $this->getDeleteForm($socialNetwork);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($socialNetwork);
            $em->flush();

            $this->addFlash('success', 'Le réseau social a bien été supprimé !');

            return $this->redirectToRoute('admin_socialnetwork_list');
        }

        return $this->redirectToRoute('admin_socialnetwork_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(SocialNetwork $socialNetwork)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('admin_socialnetwork_delete', ['id' => $socialNetwork->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }
}
