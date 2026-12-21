<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Service;
use App\Form\ServiceType;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\Form;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;
use Symfony\Component\Form\FormInterface;

/**
 * Service controller.
 */
#[Route(path: 'services')]
class ServiceController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    private CacheManager $cacheManager;
    private UploaderHelper $uploaderHelper;

    public function __construct(CacheManager $cacheManager, UploaderHelper $uploaderHelper, EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->uploaderHelper = $uploaderHelper;
        $this->cacheManager = $cacheManager;
    }

    /**
     * Lists all services.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/', name: 'service_list', methods: ['GET'])]
    public function listAction(Request $request)
    {
        $em = $this->entityManager;
        $services = $em->getRepository(Service::class)->findAll();

        return $this->render('admin/service/list.html.twig', [
            'services' => $services,
        ]);

    }

    /**
     * Lists all services (header navlist).
     *
     * @Security("is_granted('ROLE_USER')")
     */
    #[Route(path: '/navlist', name: 'service_navlist', methods: ['GET'])]
    public function navlistAction()
    {
        $em = $this->entityManager;
        $services = $em->getRepository(Service::class)->findBy(['public' => 1]);

        return $this->render('admin/service/navlist.html.twig', [
            'services' => $services,
        ]);
    }

    /**
     * add new services.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/new', name: 'service_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request)
    {

        $service = new Service();

        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->persist($service);
            $em->flush();

            if ($service->getLogo()) {
                $this->resolveLogo($service);
            }

            $this->addFlash('success', 'Le nouveau service a bien été créée !');

            return $this->redirectToRoute('service_list');
        }

        return $this->render('admin/service/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * edit service.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/{id}/edit', name: 'service_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, Service $service)
    {

        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->persist($service);
            $em->flush();

            if ($service->getLogo()) {
                $this->resolveLogo($service);
            }

            $this->addFlash('success', 'Le service a bien été édité !');

            return $this->redirectToRoute('service_list');
        }

        return $this->render('admin/service/edit.html.twig', [
            'form' => $form->createView(),
            'delete_form' => $this->getDeleteForm($service)->createView(),
        ]);
    }

    /**
     * delete service.
     *
     * @Security("is_granted('ROLE_SUPER_ADMIN')")
     */
    #[Route(path: '/{id}', name: 'service_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, Service $service)
    {

        $form = $this->getDeleteForm($service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($service);
            $em->flush();

            $this->addFlash('success', 'Le service a bien été supprimé !');
        }

        return $this->redirectToRoute('service_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(Service $service)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('service_delete', ['id' => $service->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }

    /**
     * @return string
     */
    protected function resolveLogo(Service $service)
    {
        $path = $this->uploaderHelper->asset($service, 'logoFile');

        return $this->cacheManager->getBrowserPath($path, 'service_logo');
    }

    private function getErrorMessages(Form $form)
    {
        $errors = [];

        foreach ($form->getErrors() as $key => $error) {
            if ($form->isRoot()) {
                $errors['#'][] = $error->getMessage();
            } else {
                $errors[] = $error->getMessage();
            }
        }

        foreach ($form->all() as $child) {
            if (!$child->isValid()) {
                $key = (isset($child->getConfig()->getOptions()['label'])) ? $child->getConfig()->getOptions()['label'] : $child->getName();
                $errors[$key] = $this->getErrorMessages($child);
            }
        }

        return $errors;
    }
}
