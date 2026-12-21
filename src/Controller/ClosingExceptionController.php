<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\ClosingException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;

/**
 * ClosingException controller.
 */
#[Route(path: 'closingexceptions')]
class ClosingExceptionController extends AbstractController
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
     * Closing exception widget display.
     */
    #[Route(path: '/widget', name: 'closingexception_widget', methods: ['GET'])]
    public function widgetAction(Request $request)
    {
        $em = $this->entityManager;

        $filter_title = $request->query->has('title') ? ($request->query->get('title') == 1) : true;

        $closingExceptions = $em->getRepository(ClosingException::class)->findFuturesOrOngoing();

        return $this->render('closingexception/_partial/widget.html.twig', [
            'closingExceptions' => $closingExceptions,
            'title' => $filter_title,
        ]);
    }
}
