<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\EmailTemplate;
use App\Form\EmailTemplateType;
use App\Twig\EditableText;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;

/**
 * Email template controller.
 */
#[Route(path: 'emailTemplate')]
class EmailTemplateController extends AbstractController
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
     * Lists all email templates.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/', name: 'email_template_list', methods: ['GET'])]
    public function listAction(Request $request, EditableText $editableText)
    {
        $em = $this->entityManager;
        $emailTemplates = $em->getRepository(EmailTemplate::class)->findAll();

        $refusals = [];
        foreach ($emailTemplates as $emailTemplate) {
            $refusals[$emailTemplate->getId()] = $editableText->refusalOf($emailTemplate->wrap(''));
        }

        return $this->render('admin/mail/template/list.html.twig', [
            'emailTemplates' => $emailTemplates,
            'refusals' => $refusals,
        ]);
    }

    /**
     * Create an email template.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/new', name: 'email_template_new', methods: ['GET', 'POST'])]
    public function newAction(Request $request, EditableText $editableText)
    {
        $em = $this->entityManager;
        $current_user = $this->getUser();

        $emailTemplate = new EmailTemplate();
        $form = $this->createForm(EmailTemplateType::class, $emailTemplate);
        $form->handleRequest($request);
        $this->checkText($form, $emailTemplate, $editableText);

        if ($form->isSubmitted() && $form->isValid()) {
            $emailTemplate->setCreatedBy($current_user);
            $em->persist($emailTemplate);
            $em->flush();

            $this->addFlash('success', "Modèle d'email créé");

            return $this->redirectToRoute('email_template_list');
        }

        return $this->render('admin/mail/template/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Edit an email template.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/{id}/edit', name: 'email_template_edit', methods: ['GET', 'POST'])]
    public function editAction(Request $request, EmailTemplate $emailTemplate, EditableText $editableText)
    {
        $em = $this->entityManager;
        $current_user = $this->getUser();

        $this->denyAccessUnlessGranted('edit', $emailTemplate);

        $form = $this->createForm(EmailTemplateType::class, $emailTemplate);
        $form->handleRequest($request);
        $this->checkText($form, $emailTemplate, $editableText);

        if ($form->isSubmitted() && $form->isValid()) {
            $emailTemplate->setUpdatedBy($current_user);
            $em->persist($emailTemplate);
            $em->flush();

            $this->addFlash('success', "Modèle d'email édité");

            return $this->redirectToRoute('email_template_list');
        }

        return $this->render('admin/mail/template/edit.html.twig', [
            'form' => $form->createView(),
            'emailTemplate' => $emailTemplate,
        ]);
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function checkText(FormInterface $form, EmailTemplate $emailTemplate, EditableText $editableText): void
    {
        if ($form->isSubmitted() && $refusal = $editableText->refusalOf($emailTemplate->wrap(''))) {
            $form->get('content')->addError(new FormError($refusal));
        }
    }
}
