<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\AnonymousBeneficiary;
use App\Entity\Client;
use App\Entity\User;
use App\Event\AnonymousBeneficiaryCreatedEvent;
use App\Event\AnonymousBeneficiaryRecallEvent;
use App\Form\AnonymousBeneficiaryType;
use App\Form\UserAdminType;
use App\Service\MembershipService;
use FOS\UserBundle\Event\UserEvent;
use FOS\UserBundle\FOSUserEvents;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Form;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * User controller.
 */
#[Route(path: 'user')]
class UserController extends AbstractController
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
     * install admin.
     */
    #[Route(path: '/install_admin', name: 'user_install_admin', methods: ['GET', 'POST'])]
    public function installAdminAction(Request $request)
    {
        $em = $this->entityManager;
        $user = $em->getRepository(User::class)->findByRole('ROLE_SUPER_ADMIN');

        if (count($user) > 0) { // main super admin exist
            if ($this->isGranted('ROLE_ADMIN')) {
                $new_admin = new User();
                $form = $this->createForm(UserAdminType::class, $new_admin);
                $form->handleRequest($request);
                if ($form->isSubmitted() && $form->isValid()) {
                    $new_admin->setEnabled(true);
                    $new_admin->addRole('ROLE_ADMIN');
                    $em->persist($new_admin);
                    $em->flush();

                    $this->addFlash('success', 'new user admin created with success !');

                    return $this->redirectToRoute('admin');
                }

                return $this->render('admin/user/new_admin.html.twig', [
                    'form' => $form->createView(),
                ]);

            }
            $this->addFlash('error', 'Main super admin user already exist !');

            return $this->redirectToRoute('homepage');

        }
        // main super admin not created yet: created from the command line only (I-SEC-11)
        $this->addFlash('error', 'Aucun super admin : le créer en ligne de commande avec bin/console app:user:install_super_admin.');

        return $this->redirectToRoute('homepage');
    }

    /**
     * change_password.
     *
     * @return Response
     */
    #[Route(path: '/change_password', name: 'user_change_password', methods: ['GET', 'POST'])]
    public function changePasswordAction(Request $request, EventDispatcherInterface $event_dispatcher, #[CurrentUser] User $current_user)
    {
        if (!$this->isGranted('IS_AUTHENTICATED_FULLY')) {
            throw $this->createAccessDeniedException();
        }
        $formBuilder = $this->createFormBuilder();
        $formBuilder->add('password', PasswordType::class, ['label' => 'Un mot de passe', 'trim' => true]);
        $formBuilder->add('password_repeat', PasswordType::class, ['label' => 'Le même une deuxième fois', 'trim' => true]);
        $form = $formBuilder->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            if ($form->getData()['password'] === $form->getData()['password_repeat']) {
                $current_user->setPlainPassword($form->getData()['password']);

                $em = $this->entityManager;
                $em->persist($current_user);
                $em->flush();

                $event = new UserEvent($current_user, $request);
                $event_dispatcher->dispatch($event, FOSUserEvents::USER_PASSWORD_CHANGED);

                $this->addFlash('success', 'Mot de passe enregistré, merci !');

                return $this->redirectToRoute('homepage');
            }
            $this->addFlash('error', 'Attention : tes deux mots de passe ne sont pas identique !');


        }

        return $this->render('user/change_password.html.twig', ['form' => $form->createView()]);
    }

    /**
     * Creates a new user entity.
     */
    #[IsGranted('ROLE_USER_VIEWER')]
    #[Route(path: '/quick_new', name: 'user_quick_new', methods: ['GET', 'POST'])]
    public function quickNewAction(Request $request, MailerInterface $mailer, EventDispatcherInterface $event_dispatcher, #[CurrentUser] User $current_user)
    {
        $em = $this->entityManager;

        $ab = new AnonymousBeneficiary();

        $form = $this->createForm(AnonymousBeneficiaryType::class, $ab);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ab->setRegistrar($current_user);
            $em->persist($ab);
            $em->flush();

            $event_dispatcher->dispatch(new AnonymousBeneficiaryCreatedEvent($ab), AnonymousBeneficiaryCreatedEvent::NAME);

            $this->addFlash('success', 'La nouvelle adhésion a bien été prise en compte !');

            return $this->redirectToRoute('user_quick_new');
        }

        return $this->render('user/quick_new.html.twig', [
            'anonymous_beneficiary' => $ab,
            'form' => $form->createView(),
        ]);
    }

    /**
     * remove role of user.
     *
     * @param mixed $role
     *
     * @return RedirectResponse
     */
    #[IsGranted('ROLE_ADMIN')]
    #[Route(path: '/{id}/removeRole/{role}', name: 'user_remove_role', methods: ['POST'])]
    public function removeRoleAction(Request $request, User $user, $role, #[CurrentUser] User $current_user)
    {
        $em = $this->entityManager;

        if (!$this->isCsrfTokenValid('user_role_' . $user->getId() . '_' . $role, $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, merci de réessayer depuis la fiche du membre.');

            return $this->redirectToShow($user);
        }

        // cannot remove a nonexistant role
        if (!$user->hasRole($role)) {
            $this->addFlash('warning', $user . ' ne possède pas le rôle ' . $role);

            return $this->redirectToShow($user);
        }
        // only ROLE_SUPER_ADMIN can remove ROLE_ADMIN to users
        if ($role == 'ROLE_ADMIN' && !$current_user->hasRole('ROLE_SUPER_ADMIN')) {
            $this->addFlash('warning', 'Vous n\'avez pas les droits pour retirer le rôle ' . $role);

            return $this->redirectToShow($user);
        }

        $user->removeRole($role);
        $em->persist($user);
        $em->flush();

        $this->addFlash('success', 'Le rôle ' . $role . ' a bien été retiré à ' . $user);

        return $this->redirectToShow($user);
    }

    /**
     * add role of user.
     *
     * @param mixed $role
     *
     * @return RedirectResponse
     */
    #[IsGranted('ROLE_ADMIN')]
    #[Route(path: '/{id}/addRole/{role}', name: 'user_add_role', methods: ['POST'])]
    public function addRoleAction(Request $request, User $user, $role, #[CurrentUser] User $current_user)
    {
        $em = $this->entityManager;

        if (!$this->isCsrfTokenValid('user_role_' . $user->getId() . '_' . $role, $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, merci de réessayer depuis la fiche du membre.');

            return $this->redirectToShow($user);
        }

        // cannot add an existing role
        if ($user->hasRole($role)) {
            $this->addFlash('warning', $user . ' possède déjà le rôle ' . $role);

            return $this->redirectToShow($user);
        }
        // only ROLE_SUPER_ADMIN can add ROLE_ADMIN to users
        if ($role == 'ROLE_ADMIN' && !$current_user->hasRole('ROLE_SUPER_ADMIN')) {
            $this->addFlash('warning', 'Vous n\'avez pas les droits pour ajouter le rôle ' . $role);

            return $this->redirectToShow($user);
        }

        $user->addRole($role);
        $em->persist($user);
        $em->flush();

        $this->addFlash('success', 'Le rôle ' . $role . ' a bien été ajouté à ' . $user);

        return $this->redirectToShow($user);
    }

    /**
     * self_register.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/self_register', name: 'user_self_register', methods: ['GET'])]
    public function selfRegistrationAction(MembershipService $membership_service, #[CurrentUser] User $current_user)
    {
        if (!$current_user->getBeneficiary()) {
            $this->addFlash('warning', 'Ce compte n\'est rattaché à aucun membre : il n\'y a pas d\'adhésion à renouveler.');

            return $this->redirectToRoute('homepage');
        }

        $membership = $current_user->getBeneficiary()->getMembership();
        if (!$membership_service->canRegister($membership)) {
            $this->addFlash('warning', 'Pas besoin de ré-adhérer pour le moment :)');

            return $this->redirectToRoute('homepage');
        }

        return $this->render('user/self_register.html.twig');
    }

    /**
     * remove client from user.
     *
     * @param mixed $client_id
     */
    #[Route(path: '/{username}/remove_client/{client_id}', name: 'user_client_remove', methods: ['POST'])]
    #[IsCsrfTokenValid('user_client_remove', tokenKey: '_token')]
    public function removeClientUserAction(User $user, $client_id, #[CurrentUser] User $current_user)
    {
        if (!$this->isGranted('IS_AUTHENTICATED_FULLY')) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isGranted('ROLE_ADMIN') && ($current_user != $user)) {
            throw $this->createAccessDeniedException();
        }
        if ($client_id) {
            $client = $this->entityManager->getRepository(Client::class)->find($client_id);
            if ($client) {
                if ($user->getClients()->contains($client)) {
                    $user->removeClient($client);
                    $this->entityManager->flush();
                    $this->addFlash('success', 'Le service a bien été supprimé de votre compte');
                } else {
                    $this->addFlash('error', 'ce client n\'est pas associé à votre compte');
                }
            } else {
                $this->addFlash('error', 'ce client n\'existe pas');
            }
        } else {
            $this->addFlash('error', 'ce client n\'existe pas');
        }

        return $this->redirectToRoute('fos_user_profile_show');
    }

    /**
     * Deletes a user entity.
     *
     * @return RedirectResponse
     */
    #[IsGranted('ROLE_SUPER_ADMIN')]
    #[Route(path: '/{id}/delete', name: 'user_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, User $user)
    {
        $em = $this->entityManager;

        $form = $this->createDeleteForm($user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->remove($user);
            $em->flush();

            $this->addFlash('success', "L'utilisateur a bien été supprimé");
        }

        return $this->redirectToRoute('user_index');
    }

    /**
     * List all unconfirmed users.
     */
    #[IsGranted('ROLE_USER_VIEWER')]
    #[Route(path: '/pre_users', name: 'pre_user_index', methods: ['GET'])]
    public function preUsersAction()
    {
        /** @var AnonymousBeneficiary[] $anonymousBeneficiaries */
        $anonymousBeneficiaries = $this->entityManager->getRepository(AnonymousBeneficiary::class)->findBy(
            [],
            ['createdAt' => 'DESC']
        );

        return $this->render('admin/pre_user/list.html.twig', [
            'anonymousBeneficiaries' => $anonymousBeneficiaries,
        ]);
    }

    /**
     * Recall unconfirmed user.
     */
    #[IsGranted('ROLE_USER_VIEWER')]
    #[Route(path: '/pre_users/{id}/recall', name: 'pre_user_recall', methods: ['POST'])]
    #[IsCsrfTokenValid('pre_user_recall', tokenKey: '_token')]
    public function quickNewRecallAction(Request $request, AnonymousBeneficiary $anonymousBeneficiary, EventDispatcherInterface $event_dispatcher)
    {
        $event_dispatcher->dispatch(new AnonymousBeneficiaryRecallEvent($anonymousBeneficiary), AnonymousBeneficiaryRecallEvent::NAME);

        $anonymousBeneficiary->setRecallDate(new \DateTime());
        $em = $this->entityManager;
        $em->persist($anonymousBeneficiary);
        $em->flush();

        $this->addFlash('success', 'La relance a été envoyée !');

        $referer = $request->headers->get('referer');

        return new RedirectResponse($referer);
    }

    /**
     * Delete unconfirmed user.
     */
    #[IsGranted('ROLE_USER_MANAGER')]
    #[Route(path: '/pre_users/{id}/delete', name: 'pre_user_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('pre_user_delete', tokenKey: '_token')]
    public function preUsersDeleteAction(AnonymousBeneficiary $anonymousBeneficiary, SessionInterface $session)
    {
        $this->entityManager->remove($anonymousBeneficiary);
        $this->entityManager->flush();

        $this->addFlash('success', 'La pré-adhésion a bien été supprimée');

        return $this->redirectToRoute('pre_user_index');
    }

    /**
     * Creates a form to delete a user entity.
     *
     * @param User $user The user entity
     *
     * @return Form The form
     */
    private function createDeleteForm(User $user)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('user_delete', ['id' => $user->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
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

    private function redirectToShow(User $user)
    {
        if ($user->getBeneficiary()) {
            $memberNumber = $user->getBeneficiary()->getMembership()->getMemberNumber();
            if ($this->isGranted('ROLE_ADMIN')) {
                return $this->redirectToRoute('member_show', ['member_number' => $memberNumber]);
            }

            return $this->redirectToRoute('member_show', ['member_number' => $memberNumber, 'token' => $user->getTmpToken($this->requestStack->getSession()->get('token_key') . $this->getCurrentAppUser()->getUsername())]);
        }

        return $this->redirectToRoute('homepage');

    }
}
