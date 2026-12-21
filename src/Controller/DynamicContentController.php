<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\DynamicContent;
use App\Twig\EditableText;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;

/**
 * Dynamic content controller.
 */
#[Route(path: 'content')]
class DynamicContentController extends AbstractController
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
     * Lists all dynamic contents.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/', name: 'dynamic_content_list', methods: ['GET'])]
    public function listAction(Request $request, EditableText $editableText)
    {
        $em = $this->entityManager;
        $dynamicContents = $em->getRepository(DynamicContent::class)->findAll();
        $dynamicContentsByType = [];
        $refusals = [];

        foreach ($dynamicContents as $dynamicContent) {
            $type = $dynamicContent->getType();
            if (!isset($dynamicContentsByType[$type])) {
                $dynamicContentsByType[$type] = [];
            }
            $dynamicContentsByType[$type][] = $dynamicContent;
            $refusals[$dynamicContent->getId()] = $this->refusal($dynamicContent, $editableText);
        }

        return $this->render('admin/content/list.html.twig', [
            'dynamicContentsByType' => $dynamicContentsByType,
            'refusals' => $refusals,
        ]);
    }

    /**
     * Edit a dynamic content.
     *
     * @Security("is_granted('ROLE_PROCESS_MANAGER')")
     */
    #[Route(path: '/{id}/edit', name: 'dynamic_content_edit', methods: ['GET', 'POST'])]
    public function dynamicContentEditAction(Request $request, DynamicContent $dynamicContent, EditableText $editableText)
    {
        $em = $this->entityManager;
        $current_user = $this->getUser();

        $form = $this->createForm('App\Form\DynamicContentType', $dynamicContent);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $refusal = $this->refusal($dynamicContent, $editableText)) {
            $form->get('content')->addError(new FormError($refusal));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            if ($dynamicContent->getContent() == null) {
                $dynamicContent->setContent('');
            }
            $dynamicContent->setUpdatedBy($current_user);
            $em->persist($dynamicContent);
            $em->flush();

            $this->addFlash('success', 'Contenu dynamique édité !');

            return $this->redirectToRoute('dynamic_content_list');
        }

        return $this->render('admin/content/edit.html.twig', [
            'dynamicContent' => $dynamicContent,
            'form' => $form->createView(),
        ]);
    }

    private function refusal(DynamicContent $dynamicContent, EditableText $editableText): ?string
    {
        return $dynamicContent->isWrittenInTwig() ? $editableText->refusalOf($dynamicContent->getContent()) : null;
    }
}
