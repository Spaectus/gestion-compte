<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\OpeningHour;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\OpeningHourKind;

/**
 * OpeningHour controller.
 */
#[Route(path: 'openinghours')]
class OpeningHourController extends AbstractController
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
     * Opening hours widget display.
     */
    #[Route(path: '/widget', name: 'openinghour_widget', methods: ['GET'])]
    public function widgetAction(Request $request)
    {
        $em = $this->entityManager;

        $openingHourKind = null;

        $filter_title = $request->query->has('title') ? ($request->query->get('title') == 1) : true;
        $filter_kind_title = $request->query->has('kind_title') ? ($request->query->get('kind_title') == 1) : true;
        $filter_align = $request->query->has('align') ? $request->query->get('align') : 'center';

        $filter_opening_hour_kind_id = $request->query->get('opening_hour_kind_id');
        if ($filter_opening_hour_kind_id) {
            $openingHourKind = $em->getRepository(OpeningHourKind::class)->find($filter_opening_hour_kind_id);
        }

        $openingHours = $em->getRepository(OpeningHour::class)->findAll($openingHourKind);

        return $this->render('openinghour/_partial/widget.html.twig', [
            'openingHours' => $openingHours,
            'openingHourKind' => $openingHourKind,
            'title' => $filter_title,
            'kind_title' => $filter_kind_title,
            'align' => $filter_align,
        ]);
    }
}
