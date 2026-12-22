<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\HelloassoPayment;
use App\Event\HelloassoEvent;
use App\Form\AutocompleteBeneficiaryType;
use App\Helper\SwipeCard as SwipeCardHelper;
use App\Providers\Helloasso\HelloassoClient;
use App\Providers\Helloasso\HelloassoPaymentHandler;
use Psr\Http\Client\ClientExceptionInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormInterface;

/**
 * Helloasso controller.
 */
#[Route(path: 'helloasso')]
class HelloassoController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    /**
     * @var TokenStorageInterface
     */
    private $tokenStorage;

    public function __construct(EntityManagerInterface $entityManager, TokenStorageInterface $tokenStorage)
    {
        $this->entityManager = $entityManager;
        $this->tokenStorage = $tokenStorage;
    }

    /**
     * Helloasso payments list.
     */
    #[IsGranted('ROLE_FINANCE_MANAGER')]
    #[Route(path: '/payments', name: 'helloasso_payments', methods: ['GET'])]
    public function helloassoPaymentsAction(Request $request)
    {
        if (!($currentPage = $request->query->get('page'))) {
            $currentPage = 1;
        }
        $limit = 50;
        $max = $this->entityManager->createQueryBuilder()->from('App\Entity\HelloassoPayment', 'n')
            ->select('count(n.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;

        $page_count = intval($max / $limit);
        if ($max > 0) {
            $page_count += (($max % $limit) > 0) ? 1 : 0;
        }

        $payments = $this->entityManager
            ->getRepository(HelloassoPayment::class)
            ->findBy([], ['createdAt' => 'DESC', 'date' => 'DESC'], $limit, ($currentPage - 1) * $limit)
        ;

        $delete_forms = [];
        foreach ($payments as $payment) {
            $delete_forms[$payment->getId()] = $this->getPaymentDeleteForm($payment)->createView();
        }

        $campaigns = [];
        $campaign_ids = array_unique(array_map(function ($payment) {
            return $payment->getCampaignId();
        }, $payments));
        foreach ($campaign_ids as $id) {
            $campaigns[intval($id)] = ['url' => null, 'name' => null];
        }

        return $this->render('admin/helloasso/payments.html.twig', [
            'payments' => $payments,
            'campaigns' => $campaigns,
            'delete_forms' => $delete_forms,
            'current_page' => $currentPage,
            'page_count' => $page_count,
        ]);
    }

    /**
     * Helloasso browser.
     */
    #[IsGranted('ROLE_FINANCE_MANAGER')]
    #[Route(path: '/browser', name: 'helloasso_browser', methods: ['GET'])]
    public function helloassoBrowserAction(HelloassoClient $helloassoClient)
    {
        try {
            $campaigns = $helloassoClient->getForms();
        } catch (ClientExceptionInterface $e) {
            $this->addFlash('error', 'Connexion à helloasso impossible');

            return $this->redirectToRoute('admin');
        }

        return $this->render('admin/helloasso/browser.html.twig', ['campaigns' => $campaigns]);
    }

    #[IsGranted('ROLE_FINANCE_MANAGER')]
    #[Route(path: '/browser/{formType}/{slug}', name: 'helloasso_campaign_details', methods: ['GET'])]
    public function helloassoCampaignDetailsAction(Request $request, HelloassoClient $helloassoClient, string $formType, string $slug): Response
    {
        $currentPage = $request->query->get('page', 1);

        try {
            $payments = $helloassoClient->getFormPayments($formType, $slug, ['page' => $currentPage]);
            $details = $helloassoClient->getFormDetails($formType, $slug);
        } catch (ClientExceptionInterface $e) {
            $this->addFlash('error', 'campaign not found');

            return $this->redirectToRoute('helloasso_browser');
        }

        return $this->render('admin/helloasso/browser.html.twig', [
            'payments' => $payments->data,
            'campaign' => $details,
            'current_page' => $currentPage,
            'page_count' => max($payments->pagination->totalPages, 1),
        ]);
    }

    /**
     * Helloasso manual paiement add.
     */
    #[IsGranted('ROLE_FINANCE_MANAGER')]
    #[Route(path: '/manualPaimentAdd/{paymentId}', name: 'helloasso_manual_paiement_add', methods: ['POST'])]
    public function helloassoManualPaimentAddAction(Request $request, HelloassoClient $helloassoClient, HelloassoPaymentHandler $paymentHandler, string $paymentId)
    {

        try {
            $payment = $helloassoClient->getPayment($paymentId);
        } catch (ClientExceptionInterface $e) {
            $this->addFlash('error', 'Impossible de récupérer les informations depuis helloasso');
            $formType = $request->query->get('formType');
            $slug = $request->query->get('slug');
            if (is_string($formType) && is_string($slug)) {
                return $this->redirectToRoute('helloasso_campaign_details', ['formType' => $formType, 'slug' => $slug]);
            }

            return $this->redirectToRoute('helloasso_browser');
        }

        $newPayment = $paymentHandler->savePayments([$payment]);

        if (count($newPayment) === 0) {
            $this->addFlash('error', 'Ce paiement est déjà enregistré');
        } else {
            $this->addFlash('success', 'Ce paiement a bien été enregistré');
        }

        return $this->redirectToRoute('helloasso_campaign_details', ['formType' => $payment->order->formType, 'slug' => $payment->order->formSlug]);
    }

    /**
     * remove payment.
     */
    #[IsGranted('ROLE_SUPER_ADMIN')]
    #[Route(path: '/payments/{id}', name: 'helloasso_payment_remove', methods: ['DELETE'])]
    public function removePaymentAction(Request $request, HelloassoPayment $payment)
    {

        $form = $this->getPaymentDeleteForm($payment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            if ($payment->getRegistration()) {
                $this->addFlash('error', 'ce paiement est lié à une adhésion');

                return $this->redirectToRoute('helloasso_payments');
            }
            $em->remove($payment);
            $em->flush();
            $this->addFlash('success', 'Le paiement a bien été supprimé !');
        }

        return $this->redirectToRoute('helloasso_payments');
    }

    /**
     * edit payment.
     */
    #[IsGranted('ROLE_FINANCE_MANAGER')]
    #[Route(path: '/payment/{id}/edit', name: 'helloasso_payment_edit', methods: ['GET', 'POST'])]
    public function editPaymentAction(Request $request, HelloassoPayment $payment, EventDispatcherInterface $event_dispatcher)
    {

        $form = $this->createPaymentEditForm($payment);
        $form->handleRequest($request);

        if ($payment->getRegistration()) {
            $this->addFlash('error', 'Désolé, cette adhésion est déjà associée à un membre valide');

            return $this->redirectToRoute('helloasso_payments');
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $beneficiary = $form->get('subscriber')->getData();

            $event_dispatcher->dispatch(
                new HelloassoEvent($payment, $beneficiary->getUser()),
                HelloassoEvent::ORPHAN_SOLVE
            );

            $this->addFlash('success', "L'adhésion a été mise à jour avec succès pour " . $beneficiary);

            return $this->redirectToRoute('helloasso_payments');
        }

        return $this->render('admin/helloasso/payment_modal.html.twig', [
            'payment' => $payment,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @return FormInterface
     */
    protected function getPaymentDeleteForm(HelloassoPayment $payment)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('helloasso_payment_remove', ['id' => $payment->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }

    /**
     * Creates a form to edit a payment entity.
     *
     * @param HelloassoPayment $payment The payment entity
     *
     * @return Form
     */
    private function createPaymentEditForm(HelloassoPayment $payment)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('helloasso_payment_edit', ['id' => $payment->getId()]))
            ->add('subscriber', AutocompleteBeneficiaryType::class, ['label' => 'Numéro d\'adhérent ou nom du membre', 'required' => true])
            ->getForm()
        ;
    }

    /**
     * resolve orphan payment.
     *
     * @param mixed $code
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/payment/{id}/resolve_orphan/{code}', name: 'helloasso_resolve_orphan', methods: ['GET'])]
    public function resolveOrphan(HelloassoPayment $payment, $code, SwipeCardHelper $swipeCardHelper)
    {
        $code = urldecode($code);
        $email = $swipeCardHelper->vigenereDecode($code);
        if ($email == $payment->getEmail()) {
            if ($payment->getRegistration()) {
                $this->addFlash('error', 'Le paiement helloasso que tu cherches à corriger n\'a plus besoin de ton aide !');
            } else {
                return $this->render(
                    'user/helloasso_resolve_orphan.html.twig',
                    ['payment' => $payment]
                );
            }
        } else {
            $this->addFlash('error', 'Oups, ce lien ne semble pas fonctionner !');
        }

        return $this->redirectToRoute('homepage');
    }

    /**
     * confirm resolve orphan payment.
     *
     * @param mixed $code
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/payment/{id}/confirm_resolve_orphan/{code}', name: 'helloasso_confirm_resolve_orphan', methods: ['POST'])]
    #[IsCsrfTokenValid('helloasso_confirm_resolve_orphan', tokenKey: '_token')]
    public function confirmOrphan(HelloassoPayment $payment, $code, EventDispatcherInterface $event_dispatcher, SwipeCardHelper $swipeCardHelper, #[CurrentUser] User $current_user)
    {
        $code = urldecode($code);
        $email = $swipeCardHelper->vigenereDecode($code);
        if ($email == $payment->getEmail() && $payment->getRegistration()) {
            $this->addFlash('error', 'Le paiement helloasso que tu cherches à corriger n\'a plus besoin de ton aide !');
        } elseif ($email == $payment->getEmail()) {
            $this->addFlash('success', 'Merci !');
            $event_dispatcher->dispatch(
                new HelloassoEvent($payment, $current_user),
                HelloassoEvent::ORPHAN_SOLVE
            );
        } else {
            $this->addFlash('error', 'Oups, ce lien ne semble pas fonctionner !');
        }

        return $this->redirectToRoute('homepage');
    }

    /**
     * exit app and redirect to resolve.
     *
     * @param mixed $code
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/payment/{id}/orphan_exit_and_back/{code}', name: 'helloasso_orphan_exit_and_back', methods: ['POST'])]
    #[IsCsrfTokenValid('helloasso_orphan_exit_and_back', tokenKey: '_token')]
    public function orphanExitAndConfirm(Request $request, HelloassoPayment $payment, $code)
    {
        $this->tokenStorage->setToken(null);
        $request->getSession()->invalidate();

        return $this->redirectToRoute('helloasso_resolve_orphan', ['id' => $payment->getId(), 'code' => $code]);
    }
}
