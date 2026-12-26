<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Beneficiary;
use App\Helper\SwipeCard as SwipeCardHelper;
use App\Entity\SwipeCard as SwipeCardEntity;
use App\Security\SwipeCardVoter;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\SwipeCard;

/**
 * User controller.
 */
#[Route(path: 'sw')]
class SwipeCardController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    /** CSRF token of the badge forms (pair, enable, disable, delete). */
    public const CSRF_TOKEN_ID = 'swipe_card';

    private SwipeCardHelper $swipeCardHelper;

    public function __construct(SwipeCardHelper $swipeCardHelper, EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->swipeCardHelper = $swipeCardHelper;
    }

    public function homepageAction()
    {
        return $this->render('user/swipe_card/homepage.html.twig');
    }

    /**
     * activate (pair) Swipe Card.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/activate', name: 'activate_swipe', methods: ['POST'])]
    public function activateSwipeCardAction(Request $request, #[CurrentUser] User $current_user)
    {
        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, merci de réessayer.');

            return $this->redirectToRoute('homepage');
        }
        $em = $this->entityManager;

        $referer = $request->headers->get('referer');
        $code = $request->request->get('code');
        $beneficiaryId = $request->request->get('beneficiary');

        // get beneficiary
        /** @var null|Beneficiary $beneficiary */
        $beneficiary = $beneficiaryId ? $em->getRepository(Beneficiary::class)->find($beneficiaryId) : null;
        if (!$beneficiary) {
            throw $this->createNotFoundException('Bénéficiaire introuvable');
        }

        // the voter is asked about the beneficiary the form names, not about a blank card
        $requestedCard = new SwipeCardEntity();
        $requestedCard->setBeneficiary($beneficiary);
        $this->denyAccessUnlessGranted(SwipeCardVoter::PAIR, $requestedCard);

        // verify code
        if (!SwipeCardEntity::checkEAN13($code)) {
            $this->addFlash('error', 'Hum, ces chiffres ne correspondent pas à un code badge valide... 🤔');

            return new RedirectResponse($referer);
        }
        $code = substr($code, 0, -1);  // remove controle
        if ($code === '421234567890') {
            $this->addFlash('warning', 'Hihi, ceci est le numéro d\'exemple 😁 Utilise un badge physique 🍌');

            return new RedirectResponse($referer);
        }

        // beneficiary should have 0 enabled cards
        $beneficiaryCards = $beneficiary->getEnabledSwipeCards();
        if ($beneficiaryCards->count()) {
            if ($current_user === $beneficiary->getUser()) {
                $this->addFlash('error', 'Ton compte possède déjà un badge actif');
            } else {
                $this->addFlash('error', 'Il existe déjà un badge actif associé à ce compte');
            }

            return new RedirectResponse($referer);
        }

        // card should not be already in use
        $card = $em->getRepository(SwipeCard::class)->findOneBy(['code' => $code]);
        if ($card) {
            if ($beneficiary != $card->getBeneficiary()) {
                $this->addFlash('error', 'Ce badge est déjà associé à un autre utilisateur 👮');
            } else {
                $this->addFlash('error', 'Oups ! Ce badge est déjà associé mais il est inactif. Réactive-le !');
            }

            return new RedirectResponse($referer);
        }

        $lastCard = $em->getRepository(SwipeCard::class)->findLast($beneficiary);
        $card = new SwipeCardEntity();
        $card->setBeneficiary($beneficiary);
        $card->setCode($code);
        $card->setNumber($lastCard ? max($lastCard->getNumber(), $beneficiary->getSwipeCards()->count()) + 1 : 1);
        $card->setEnable(true);
        $em->persist($card);
        $em->flush();

        $this->addFlash('success', 'Le badge ' . $card->getcode() . ' a bien été associé à ton compte.');

        return new RedirectResponse($referer);
    }

    /**
     * enable existing Swipe Card.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/enable', name: 'enable_swipe', methods: ['POST'])]
    public function enableSwipeCardAction(Request $request, #[CurrentUser] User $current_user)
    {
        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, merci de réessayer.');

            return $this->redirectToRoute('homepage');
        }
        $em = $this->entityManager;

        $referer = $request->headers->get('referer');
        $code = $request->request->get('code');
        $code = $this->swipeCardHelper->vigenereDecode($code);
        $beneficiaryId = $request->request->get('beneficiary');

        // get beneficiary
        /** @var null|Beneficiary $beneficiary */
        $beneficiary = $em->getRepository(Beneficiary::class)->find($beneficiaryId);

        // beneficiary should have 0 enabled cards
        $beneficiaryCards = $beneficiary->getEnabledSwipeCards();
        if ($beneficiaryCards->count()) {
            $this->addFlash('error', 'Tu as déjà un badge actif');

            return new RedirectResponse($referer);
        }

        $card = $em->getRepository(SwipeCard::class)->findOneBy(['code' => $code]);
        if ($card) {
            $this->denyAccessUnlessGranted(SwipeCardVoter::ENABLE, $card);
            if ($beneficiary != $card->getBeneficiary()) {
                if ($current_user === $beneficiary->getUser()) {
                    $this->addFlash('error', 'Ce badge ne t\'appartient pas');
                } else {
                    $this->addFlash('error', 'Ce badge n\'appartient pas au bénéficiaire');
                }
            } else {
                $card->setEnable(true);
                $card->setDisabledAt(null);
                $em->persist($card);
                $em->flush();
                $this->addFlash('success', 'Le badge #' . $card->getNumber() . ' a bien été réactivé');
            }
        } else {
            $this->addFlash('error', 'Aucun badge ne correspond à ce code');
        }

        return new RedirectResponse($referer);
    }

    /**
     * disable Swipe Card.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/disable', name: 'disable_swipe', methods: ['POST'])]
    public function disableSwipeCardAction(Request $request, #[CurrentUser] User $current_user)
    {
        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, merci de réessayer.');

            return $this->redirectToRoute('homepage');
        }
        $em = $this->entityManager;

        $referer = $request->headers->get('referer');
        $code = $request->request->get('code');
        $code = $this->swipeCardHelper->vigenereDecode($code);
        $beneficiaryId = $request->request->get('beneficiary');

        // get beneficiary
        /** @var null|Beneficiary $beneficiary */
        $beneficiary = $em->getRepository(Beneficiary::class)->find($beneficiaryId);

        $card = $em->getRepository(SwipeCard::class)->findOneBy(['code' => $code]);
        if ($card) {
            $this->denyAccessUnlessGranted(SwipeCardVoter::DISABLE, $card);
            if ($beneficiary != $card->getBeneficiary()) {
                if ($current_user === $beneficiary->getUser()) {
                    $this->addFlash('error', 'Ce badge ne t\'appartient pas');
                } else {
                    $this->addFlash('error', 'Ce badge n\'appartient pas au bénéficiaire');
                }
            } else {
                $card->setEnable(false);
                $em->persist($card);
                $em->flush();
                $this->addFlash('success', 'Ce badge est maintenant désactivé');
            }
        } else {
            $this->addFlash('error', 'Aucune badge trouvé');
        }

        return new RedirectResponse($referer);
    }

    /**
     * remove Swipe Card.
     */
    #[IsGranted('ROLE_ADMIN')]
    #[Route(path: '/delete', name: 'delete_swipe', methods: ['POST'])]
    public function deleteAction(Request $request)
    {
        if (!$this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton de sécurité invalide, merci de réessayer.');

            return $this->redirectToRoute('homepage');
        }
        $em = $this->entityManager;

        $referer = $request->headers->get('referer');
        $code = $request->request->get('code');
        $code = $this->swipeCardHelper->vigenereDecode($code);

        $card = $em->getRepository(SwipeCard::class)->findOneBy(['code' => $code]);

        if ($card) {
            $this->denyAccessUnlessGranted(SwipeCardVoter::DELETE, $card);
            $em->remove($card);
            $em->flush();
            $this->addFlash('success', 'Le badge a bien été supprimé');
        } else {
            $this->addFlash('error', 'Aucune badge trouvé');
        }

        return new RedirectResponse($referer);
    }

    /**
     * Swipe Card QR Code.
     *
     * @param string $code
     *
     * @return Response A Response instance
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/{code}/br.png', name: 'swipe_br', methods: ['GET'], requirements: ['code' => '.+'])]
    public function brAction(Request $request, $code)
    {
        $code = urldecode($code);
        $code = $this->swipeCardHelper->vigenereDecode($code);
        $em = $this->entityManager;
        $card = $em->getRepository(SwipeCard::class)->findOneBy(['code' => $code]);
        if (!$card instanceof SwipeCardEntity) {
            throw $this->createAccessDeniedException();
        }
        $this->denyAccessUnlessGranted(SwipeCardVoter::VIEW, $card);
        $content = $card->getBarcode();

        return new Response(
            $content,
            Response::HTTP_OK,
            [
                'Content-Type' => 'image/png',
                'Content-Length' => strlen($content),
                'Content-Disposition' => HeaderUtils::makeDisposition(ResponseHeaderBag::DISPOSITION_INLINE, 'br.png'),
            ]
        );
    }
}
