<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\ProcessUpdate;
use App\Entity\Shift;
use App\Form\ProcessUpdateType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Form\FormInterface;

/**
 * Process update controller. Correspond to the pages
 * "Gérer les nouveautés" -> Liste des procédures / nouveautés.
 */
#[Route(path: 'process/updates')]
class ProcessUpdateController extends AbstractController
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
     * Lists all process updates.
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/', name: 'process_update_list', methods: ['GET'])]
    public function listAction(Request $request, #[CurrentUser] User $current_user)
    {
        // todo paginate

        $em = $this->entityManager;
        $processUpdates = $em->getRepository(ProcessUpdate::class)->findBy([], ['date' => 'DESC']);

        $delete_forms = [];
        foreach ($processUpdates as $update) {
            $delete_forms[$update->getId()] = $this->createDeleteForm($update)->createView();
        }

        $lastShiftDate = null;
        $nbOfNew = null;
        if ($beneficiary = $current_user->getBeneficiary()) {
            $lastShift = $em->getRepository(Shift::class)->findLastShifted($beneficiary);
            $lastShiftDate = $current_user->getLastLogin();
            if ($lastShift) {
                $lastShiftDate = $lastShift->getStart();
            }
            $nbOfNew = $em->getRepository(ProcessUpdate::class)->countFrom($lastShiftDate);
        }


        return $this->render('process/list.html.twig', [
            'processUpdates' => $processUpdates,
            'deleteForms' => $delete_forms,
            'lastShiftDate' => $lastShiftDate,
            'nbOfNew' => $nbOfNew,
        ]);
    }

    /**
     * @return JsonResponse|Response
     */
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/count_unread', name: 'process_update_count_unread', methods: ['POST'])]
    public function countUnreadAction(Request $request)
    {
        if ($request->isXMLHttpRequest()) {
            $date = trim($request->request->get('date'));
            $date = \DateTime::createFromFormat(\DateTimeInterface::W3C, $date);
            $em = $this->entityManager;
            $nbOfNew = $em->getRepository(ProcessUpdate::class)->countFrom($date);

            return new JsonResponse(['count' => $nbOfNew, 'date' => $date->format(\DateTimeInterface::W3C)]);
        }

        return new Response('This is not ajax!', 400);
    }

    /**
     * Create a process update.
     */
    #[IsGranted('ROLE_PROCESS_MANAGER')]
    #[Route(path: '/new', name: 'process_update_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request, #[CurrentUser] User $current_user)
    {
        $emailTemplate = new ProcessUpdate();
        $form = $this->createForm(ProcessUpdateType::class, $emailTemplate);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $emailTemplate->setDate(new \DateTime());
            $emailTemplate->setAuthor($current_user);

            $em = $this->entityManager;
            $em->persist($emailTemplate);
            $em->flush();
            $this->addFlash('success', 'Mise à jour de procédure créée');

            return $this->redirectToRoute('process_update_list');

        }

        return $this->render('process/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Edit a process update.
     */
    #[IsGranted('ROLE_PROCESS_MANAGER')]
    #[Route(path: '/{id}/edit', name: 'process_update_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, ProcessUpdate $processUpdate)
    {
        $this->denyAccessUnlessGranted('edit', $processUpdate);

        $form = $this->createForm(ProcessUpdateType::class, $processUpdate);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->persist($processUpdate);
            $em->flush();
            $this->addFlash('success', 'Mise à jour de procédure éditée');

            return $this->redirectToRoute('process_update_list');

        }

        return $this->render('process/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Creates a form to delete an entity.
     *
     * @param ProcessUpdate $processUpdate the entity
     *
     * @return FormInterface The form
     */
    private function createDeleteForm(ProcessUpdate $processUpdate)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('process_update_delete', ['id' => $processUpdate->getId()]))
            ->setMethod('DELETE')
            ->getForm()
        ;
    }

    /**
     * Delete a process update.
     */
    #[Route(path: '/{id}', name: 'process_update_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, ProcessUpdate $processUpdate)
    {

        $this->denyAccessUnlessGranted('delete', $processUpdate);

        $form = $this->createDeleteForm($processUpdate);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($processUpdate);
            $em->flush();
            $this->addFlash('success', "l'entrée a bien été supprimée");
        }

        return $this->redirectToRoute('process_update_list');
    }
}
