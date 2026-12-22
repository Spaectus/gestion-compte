<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Code;
use App\Event\CodeNewEvent;
use App\Helper\SwipeCard as SwipeCardHelper;
use App\Security\CodeVoter;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Form;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use App\Entity\User;
use Symfony\Component\Form\FormInterface;

/**
 * Code controller.
 */
#[Route(path: 'codes')]
class CodeController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    /**
     * @var TokenStorageInterface
     */
    private $tokenStorage;

    // durée de validité du lien de confirmation "code_change_done" envoyé par email
    private const CODE_CHANGE_TOKEN_TTL = 30 * 24 * 60 * 60; // 30 jours

    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger, EntityManagerInterface $entityManager, TokenStorageInterface $tokenStorage)
    {
        $this->entityManager = $entityManager;
        $this->tokenStorage = $tokenStorage;
        $this->logger = $logger;
    }

    public function homepageDashboardAction()
    {
        $em = $this->entityManager;

        $codes = $em->getRepository(Code::class)->findBy(['closed' => 0], ['createdAt' => 'DESC']);
        if (!$codes) {
            $codes[] = new Code();
        }

        return $this->render('default/code/home_dashboard.html.twig', ['codes' => $codes]);
    }

    /**
     * Lists all codes.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/', name: 'codes_list', methods: ['GET'])]
    public function listAction(Request $request, #[CurrentUser] User $current_user)
    {
        $em = $this->entityManager;

        $this->logger->info('CODE : codes_list', ['username' => $current_user->getUserIdentifier()]);

        if ($current_user->hasRole('ROLE_ADMIN')) {
            $codes = $em->getRepository(Code::class)->findBy([], ['createdAt' => 'DESC'], 100);
            $old_codes =  null;
        } else {
            $codes = $em->getRepository(Code::class)->findBy(['closed' => 0], ['createdAt' => 'DESC'], 10);
            $old_codes = $em->getRepository(Code::class)->findBy(['closed' => 1], ['createdAt' => 'DESC'], 3);
        }

        if (!count($codes)) {
            $this->addFlash('warning', 'aucun code à lire');

            return $this->redirectToRoute('homepage');
        }

        $this->denyAccessUnlessGranted('view', $codes[0]);

        return $this->render('default/code/list.html.twig', [
            'codes' => $codes,
            'old_codes' => $old_codes,
        ]);
    }

    /**
     * add new code.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/new', name: 'code_edit', methods: ['GET', 'POST'])]
    public function newAction(Request $request, #[CurrentUser] User $current_user)
    {
        $em = $this->entityManager;

        $codeform = $this->createFormBuilder()
            ->setAction($this->generateUrl('code_edit'))
            ->setMethod('POST')
            ->add('code', TextType::class, ['label' => 'code', 'required' => true])
            ->add('close_old_codes', CheckboxType::class, [
                'label' => 'fermer les anciens codes ?',
                'required' => false,
                'attr' => ['class' => 'filled-in']])
            ->getForm()
        ;

        $codeform->handleRequest($request);

        if ($codeform->isSubmitted() && $codeform->isValid()) {
            $value = $codeform->get('code')->getData();
            $code = new Code();
            $code->setValue($value);
            $code->setClosed(false);
            $code->setRegistrar($current_user);

            $em->persist($code);

            if ($codeform->get('close_old_codes')->getData()) {
                // close old codes
                $open_codes = $em->getRepository(Code::class)->findBy(['closed' => 0]);
                foreach ($open_codes as $open_code) {
                    $open_code->setClosed(true);
                    $em->persist($code);
                }
                // $this->addFlash('success', 'Anciens codes fermés.');
            }

            $em->flush();

            $this->addFlash('success', '🎉 Nouveau code enregistré.');

            return $this->redirectToRoute('codes_list');
        }

        return $this->render('default/code/new.html.twig', [
            'form' => $codeform->createView(),
        ]);
    }

    /**
     * generate new code.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/generate', name: 'code_generate', methods: ['GET', 'POST'])]
    public function generateAction(Request $request, EventDispatcherInterface $event_dispatcher, #[CurrentUser] User $current_app_user)
    {
        $em = $this->entityManager;

        $my_open_codes = $em->getRepository(Code::class)->findBy(['closed' => 0, 'registrar' => $current_app_user], ['createdAt' => 'DESC']);
        $old_codes = $em->getRepository(Code::class)->findBy(['closed' => 0], ['createdAt' => 'DESC']);

        $granted = false;
        foreach ($old_codes as $code) {
            $granted = $granted || $this->isGranted('view', $code);
        }
        if (!$granted) {
            throw $this->createAccessDeniedException('Oups, les anciens codes ne peuvent pas être lu par ' . $current_app_user->getBeneficiary()->getFirstName());
        }

        if (count($my_open_codes)) {
            $this->logger->info('CODE : code_new make change screen', ['username' => $current_app_user->getUserIdentifier()]);
            if (count($old_codes) > 1) {
                return $this->render('default/code/generate.html.twig', [
                    'display' =>  true,
                    'code' => $my_open_codes[0],
                    'old_codes' => $old_codes,
                ]);
            }

            return $this->render('default/code/generate.html.twig', [
                'display' =>  true,
                'code' => $my_open_codes[0],
                'old_codes' => $my_open_codes,
            ]);

        }

        // no code open for this user

        if (!$request->query->has('generate') && !$request->request->has('generate')) { // first visit
            $this->logger->info('CODE : code_new create screen', ['username' => $current_app_user->getUserIdentifier()]);

            return $this->render('default/code/generate.html.twig');
        }

        $value = rand(0, 9999); // code aléatoire à 4 chiffres
        $code = new Code();
        $code->setValue($value);
        $code->setClosed(false);
        $code->setRegistrar($current_app_user);

        $em->persist($code);
        $em->flush();

        $this->logger->info('CODE : code_new created', ['username' => $current_app_user->getUserIdentifier()]);

        $event_dispatcher->dispatch(new CodeNewEvent($code, $old_codes), CodeNewEvent::NAME);

        $this->addFlash('success', '🎉 Bravo ! Note bien les deux codes ci-dessous ! <br>Tu peux aussi retrouver ces infos dans tes mails.');

        return $this->render('default/code/generate.html.twig', [
            'generate' =>  true,
            'code' => $code,
            'old_codes' => $old_codes,
        ]);
    }

    /**
     * toggle code.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/{id}/toggle', name: 'code_toggle', methods: ['POST'])]
    #[IsCsrfTokenValid('code_toggle', tokenKey: '_token')]
    public function toggleAction(Request $request, Code $code)
    {
        $em = $this->entityManager;

        if ($code->getClosed()) {
            $this->denyAccessUnlessGranted('open', $code);
        } else {
            $this->denyAccessUnlessGranted('close', $code);
        }

        $code->setClosed(!$code->getClosed());

        $em->persist($code);
        $em->flush();

        $this->addFlash('success', 'Le code a bien été marqué ' . (($code->getClosed()) ? 'fermé' : 'ouvert') . ' !');

        return $this->redirectToRoute('codes_list');
    }

    /**
     * close all codes.
     */
    #[Route(path: '/close_all', name: 'code_change_done', methods: ['GET'])]
    public function closeAllButMineAction(Request $request, SwipeCardHelper $swipeCardHelper)
    {
        $em = $this->entityManager;

        $logged_out = false;
        $previousToken = null;

        if ($this->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            $current_app_user = $this->getUser();
            $this->logger->info('CODE : confirm code change (logged in)', ['username' => $current_app_user->getUserIdentifier()]);
        } else {
            $token = $request->query->get('token');
            $parts = explode(',', $swipeCardHelper->vigenereDecode($token));
            $username = $parts[0];
            $timestamp = null;
            foreach ($parts as $part) {
                if (str_starts_with($part, 'ts:')) {
                    $timestamp = (int) substr($part, 3);
                }
            }
            if (null === $timestamp || (time() - $timestamp) > self::CODE_CHANGE_TOKEN_TTL) {
                // token absent, malformé, ou trop vieux : rejoué au-delà de sa durée de vie
                return $this->redirectToRoute('homepage');
            }
            $current_app_user = $em->getRepository(User::class)->findOneBy(['username' => $username]);
            if ($current_app_user) {
                $previousToken = $this->tokenStorage->getToken();
                $logged_out = true;
                $token = new UsernamePasswordToken($current_app_user, 'main', $current_app_user->getRoles());
                $this->tokenStorage->setToken($token);
                $this->logger->info('CODE : confirm code change (logged out)', ['username' => $current_app_user->getUsername()]);
            } else {
                // mute
                return $this->redirectToRoute('homepage');
            }
        }

        $my_open_codes = $em->getRepository(Code::class)->findBy(['closed' => 0, 'registrar' => $current_app_user], ['createdAt' => 'DESC']);
        $myLastCode = $my_open_codes[0];
        $codes = $em->getRepository(Code::class)->findBy(['closed' => 0], ['createdAt' => 'DESC']);
        foreach ($codes as $code) {
            if ($myLastCode->getCreatedAt() > $code->getCreatedAt()) { // only older than mine
                if ($code->getRegistrar() != $current_app_user) { // not mine
                    if ($this->isGranted(CodeVoter::VIEW, $code)) { // only the ones I can see
                        $code->setClosed(true);
                        $em->persist($code);
                    }
                }
            }
        }
        $em->flush();

        if ($logged_out) {
            $this->tokenStorage->setToken($previousToken);
        }

        $this->addFlash('success', 'Bien enregistré, merci !');

        return $this->redirectToRoute('homepage');
    }

    /**
     * delete code.
     */
    #[Route(path: '/{id}', name: 'code_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, Code $code)
    {
        $this->denyAccessUnlessGranted('delete', $code);


        $form = $this->getDeleteForm($code);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($code);
            $em->flush();

            $this->addFlash('success', 'Le code a bien été supprimé !');
        }

        return $this->redirectToRoute('codes_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(Code $code)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('code_delete', ['id' => $code->getId()]))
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
}
