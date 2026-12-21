<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\ClosingException;
use App\Form\ClosingExceptionType;
use App\Repository\ClosingExceptionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\Form\FormInterface;

/**
 * Admin ClosingException controller ("fermetures exceptionnelles" coté admin).
 */
#[Route(path: 'admin/closingexceptions')]
class AdminClosingExceptionController extends AbstractController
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
     * Admin closing exception home.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/', name: 'admin_closingexception_index', methods: ['GET'])]
    public function indexAction(Request $request)
    {
        $em = $this->entityManager;

        /** @var ClosingExceptionRepository $repository */
        $repository = $em->getRepository(ClosingException::class);
        $closingExceptionsFuture = $repository->findFutures();
        $closingExceptionsOngoing = $repository->findOngoing();
        $closingExceptionsPast = $repository->findPast(null, 10);  // only the 10 last

        $delete_forms = [];
        foreach ($closingExceptionsFuture as $closingException) {
            $delete_forms[$closingException->getId()] = $this->getDeleteForm($closingException)->createView();
        }

        return $this->render('admin/closingexception/index.html.twig', [
            'closingExceptionsFuture' => $closingExceptionsFuture,
            'closingExceptionsOngoing' => $closingExceptionsOngoing,
            'closingExceptionsPast' => $closingExceptionsPast,
            'delete_forms' => $delete_forms,
        ]);
    }

    /**
     * Admin closing exception list.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/list', name: 'admin_closingexception_list', methods: ['GET'])]
    public function listAction(Request $request)
    {
        $em = $this->entityManager;

        $closingExceptions = $em->getRepository(ClosingException::class)->findAll();

        $delete_forms = [];
        foreach ($closingExceptions as $closingException) {
            if (!$closingException->getIsPast()) {
                $delete_forms[$closingException->getId()] = $this->getDeleteForm($closingException)->createView();
            }
        }

        return $this->render('admin/closingexception/list.html.twig', [
            'closingExceptions' => $closingExceptions,
            'delete_forms' => $delete_forms,
        ]);
    }

    /**
     * Add new closing exception.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/new', name: 'admin_closingexception_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request)
    {
        $em = $this->entityManager;
        $current_user = $this->getUser();

        $closingException = new ClosingException();

        $form = $this->createForm(ClosingExceptionType::class, $closingException);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $closingException->setCreatedBy($current_user);

            $em->persist($closingException);
            $em->flush();

            $this->addFlash('success', 'La fermeture exceptionnelle a bien été crée !');

            return $this->redirectToRoute('admin_closingexception_index');
        }

        return $this->render('admin/closingexception/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Closing exception delete.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/{id}', name: 'admin_closingexception_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, ClosingException $closingException)
    {
        $em = $this->entityManager;

        $form = $this->getDeleteForm($closingException);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->remove($closingException);
            $em->flush();

            $this->addFlash('success', 'La fermeture exceptionnelle a bien été supprimée !');
        }

        return $this->redirectToRoute('admin_closingexception_index');
    }

    /**
     * Closing exception widget generator.
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    #[Route(path: '/widget_generator', name: 'admin_closingexception_widget_generator', methods: ['GET', 'POST'])]
    public function widgetGeneratorAction(Request $request)
    {
        $form = $this->createFormBuilder()
            ->add('title', CheckboxType::class, [
                'required' => false,
                'data' => true,
                'label' => 'Afficher le titre du widget ?',
                'attr' => ['class' => 'filled-in'],
            ])
            ->add('generate', SubmitType::class, ['label' => 'Générer'])
            ->getForm()
        ;

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $widgetQueryString = 'title=' . ($data['title'] ? 1 : 0);

            return $this->render('admin/closingexception/widget_generator.html.twig', [
                'form' => $form->createView(),
                'query_string' => $widgetQueryString,
            ]);
        }

        return $this->render('admin/closingexception/widget_generator.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(ClosingException $closingException)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('admin_closingexception_delete', ['id' => $closingException->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }
}
