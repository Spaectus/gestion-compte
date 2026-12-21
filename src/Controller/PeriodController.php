<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Period;
use App\Service\PeriodFormHelper;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;

/**
 * Period Controller ("semaine type" anonyme).
 */
#[Route(path: 'period')]
class PeriodController extends AbstractController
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
     * Display all the period (available and reserved) anonymized.
     *
     * @Security("is_granted('ROLE_USER')")
     */
    #[Route(path: '/', name: 'period_index', methods: ['GET', 'POST'])]
    public function indexAction(Request $request, PeriodFormHelper $formHelper)
    {
        $em = $this->entityManager;

        $defaults = [
            'job' => null,
            'filling' => null,
            'week' => null,
        ];
        $form = $formHelper->createFilterForm($this->createFormBuilder(), $defaults);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $job_filter = $form->get('job')->getData();
            $week_filter = $form->get('week')->getData();
            $filling_filter = $form->get('filling')->getData();
        } else {
            $job_filter = null;
            $week_filter = null;
            $filling_filter = null;
        }

        $periodsByDay = [];
        foreach (Period::DAYS_OF_WEEK as $i => $value) {
            $periodsByDay[$i] = $em->getRepository(Period::class)->findAll($i, $job_filter, false);
        }

        return $this->render('period/index.html.twig', [
            'periods_by_day' => $periodsByDay,
            'filter_form' => $form->createView(),
            'week_filter' => $week_filter,
            'filling_filter' => $filling_filter,
        ]);
    }
}
