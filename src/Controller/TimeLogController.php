<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Membership;
use App\Entity\TimeLog;
use App\Form\TimeLogType;
use App\Security\MembershipEditToken;
use App\Service\TimeLogService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Time Log controller.
 */
#[Route(path: 'time_log')]
class TimeLogController extends AbstractController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    private $forbid_own_timelog_new_admin;

    /** @var MembershipEditToken */
    private $editToken;

    public function __construct(bool $forbid_own_timelog_new_admin, MembershipEditToken $editToken, EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
        $this->editToken = $editToken;
        $this->forbid_own_timelog_new_admin = $forbid_own_timelog_new_admin;
    }

    /**
     * Create a new log.
     */
    #[IsGranted('ROLE_SHIFT_MANAGER')]
    #[Route(path: '/{id}/new', name: 'timelog_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request, Membership $member, TimeLogService $time_log_service, #[CurrentUser] User $current_user)
    {
        $timeLog = $time_log_service->initCustomTimeLog($member);

        $form = $this->createForm(TimeLogType::class, $timeLog);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $member_is_current_user = $current_user->getMembership() == $member;
            // check if user is allowed to create timelog
            if ($member_is_current_user && $this->forbid_own_timelog_new_admin && !$this->isGranted('ROLE_ADMIN')) {
                $this->addFlash('error', 'Vous ne pouvez pas vous rajouter de log de temps.');

                return $this->redirectToShow($member);
            }
            $timeLog->setTime($form->get('time')->getData());
            $timeLog->setDescription($form->get('description')->getData());

            $em = $this->entityManager;
            $em->persist($timeLog);
            $em->flush();

            $this->addFlash('success', 'Le log de temps a bien été créé !');

            return $this->redirectToShow($member);

        }

        return $this->redirectToShow($member);
    }

    /**
     * Delete time log.
     *
     * @param mixed $timelog_id
     *
     * @return RedirectResponse
     */
    #[IsGranted('ROLE_SUPER_ADMIN')]
    #[Route(path: '/{id}/timelog_delete/{timelog_id}', name: 'member_timelog_delete', methods: ['DELETE'])]
    #[IsCsrfTokenValid('member_timelog_delete', tokenKey: '_token')]
    public function timelogDeleteAction(Membership $member, $timelog_id)
    {
        $em = $this->entityManager;
        $timeLog = $this->entityManager->getRepository(TimeLog::class)->find($timelog_id);
        if ($timeLog->getMembership() === $member) {
            $em->remove($timeLog);
            $em->flush();
            $this->addFlash('success', 'Time log supprimé');
        } else {
            $this->addFlash('error', $timeLog->getMembership() . '<>' . $member);
            $this->addFlash('error', $timeLog->getId());
        }

        return $this->redirectToShow($member);
    }

    private function redirectToShow(Membership $member)
    {
        if (!$this->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            return $this->redirectToRoute('homepage');
        }
        if ($this->isGranted('ROLE_USER_MANAGER')) {
            return $this->redirectToRoute('member_show', ['member_number' => $member->getMemberNumber()]);
        }

        $token = $this->editToken->generate($member, $this->getUser());
        if (null === $token && !$this->isGranted('view', $member)) {
            // no token without a session key: ROLE_SHIFT_MANAGER records a time log without the right
            // to view the membership, and goes where the flash messages can be read
            return $this->redirectToRoute('homepage');
        }

        return $this->redirectToRoute('member_show', ['member_number' => $member->getMemberNumber(), 'token' => $token]);
    }
}
