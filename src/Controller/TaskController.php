<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Task;
use App\Form\TaskType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\Form;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Commission;
use Symfony\Component\Form\FormInterface;

/**
 * Task controller.
 */
#[Route(path: 'tasks')]
class TaskController extends AbstractController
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
     * Lists all tasks.
     */
    #[Route(path: '/', name: 'tasks_list', methods: ['GET'])]
    public function listAction(Request $request)
    {
        $this->denyAccessUnlessGranted('view', new Task());

        $em = $this->entityManager;
        $commissions = $em->getRepository(Commission::class)->findAll();

        return $this->render('default/task/list.html.twig', [
            'commissions' => $commissions,
            'task' => new Task(),
        ]);
    }

    /**
     * add new task.
     */
    #[Route(path: '/new', name: 'task_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request, #[CurrentUser] User $current_app_user)
    {
        $task = new Task();

        $this->denyAccessUnlessGranted('create', $task);

        $em = $this->entityManager;

        $task->setRegistrar($current_app_user);

        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $date = $form->get('due_date')->getData();
            $new_date = new \DateTime($date);
            $task->setDueDate($new_date);

            $em->persist($task);
            $em->flush();

            $this->addFlash('success', 'La nouvelle tache a bien été créée !');

            return $this->redirectToRoute('task_edit', ['id' => $task->getId()]);

        }
        if ($form->isSubmitted()) {
            foreach ($this->getErrorMessages($form) as $key => $errors) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $key . ' : ' . $error);
                }
            }
        }

        return $this->render('default/task/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * add new task.
     */
    #[Route(path: '/edit/{id}', name: 'task_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, Task $task)
    {
        $em = $this->entityManager;

        $this->denyAccessUnlessGranted('edit', $task);

        $form = $this->createForm(TaskType::class, $task);
        $form->get('due_date')->setData($task->getDueDate()->format('Y-m-d'));
        $form->get('created_at')->setData($task->getCreatedAt()->format('Y-m-d'));

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $due_date = $form->get('due_date')->getData();
            $due_date = new \DateTime($due_date);
            $task->setDueDate($due_date);

            $created_at = $form->get('created_at')->getData();
            $created_at = new \DateTime($created_at);
            $task->setCreatedAt($created_at);

            $em->persist($task);
            $em->flush();

            $this->addFlash('success', 'La tache a bien été éditée !');

            return $this->redirectToRoute('tasks_list');

        }
        if ($form->isSubmitted()) {
            foreach ($this->getErrorMessages($form) as $key => $errors) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $key . ' : ' . $error);
                }
            }
        }

        return $this->render('default/task/edit.html.twig', [
            'task' => $task,
            'form' => $form->createView(),
            'delete_form' => $this->getDeleteForm($task)->createView(),
        ]);
    }

    /**
     * task delete.
     */
    #[Route(path: '/{id}', name: 'task_delete', methods: ['DELETE'])]
    public function deleteAction(Request $request, Task $task)
    {
        $this->denyAccessUnlessGranted('delete', $task);


        $form = $this->getDeleteForm($task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $this->entityManager;
            $em->remove($task);
            $em->flush();

            $this->addFlash('success', 'La tache a bien été supprimée !');
        }

        return $this->redirectToRoute('tasks_list');
    }

    /**
     * @return FormInterface
     */
    protected function getDeleteForm(Task $task)
    {
        return $this->createFormBuilder()
            ->setAction($this->generateUrl('task_delete', ['id' => $task->getId()]))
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
