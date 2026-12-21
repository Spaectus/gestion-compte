<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\ShiftBucket;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Job;
use App\Entity\Shift;

/**
 * Widget controller.
 */
#[Route(path: 'widget')]
class WidgetController extends AbstractController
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
     * Widget display.
     *
     * Note: moved to ShiftController. Duplicate left here to avoid breaking existing widgets.
     */
    #[Route(path: '/', name: 'widget', methods: ['GET'])]
    public function widgetAction(Request $request)
    {
        $job_id = $request->query->get('job_id');
        $buckets = [];
        $display_end = $request->query->has('display_end') ? ($request->query->get('display_end') == 1) : false;
        $display_on_empty = $request->query->has('display_on_empty') ? ($request->query->get('display_on_empty') == 1) : false;
        $title = $request->query->has('title') ? ($request->query->get('title') == 1) : true;
        $job = null;
        if ($job_id) {
            $em = $this->entityManager;
            $job = $em->getRepository(Job::class)->find($job_id);
            if ($job) {
                $shifts = $em->getRepository(Shift::class)->findFutures(null, $job);
                foreach ($shifts as $shift) {
                    $day = $shift->getStart()->format('d m Y');
                    $interval = $shift->getIntervalCode();
                    if (!isset($buckets[$interval . $day])) {
                        $buckets[$interval . $day] = new ShiftBucket();
                    }
                    $buckets[$interval . $day]->addShift($shift);
                }
            }
        }

        return $this->render('admin/shift/widget/widget.html.twig', [
            'job' => $job,
            'buckets' => $buckets,
            'display_end' => $display_end,
            'display_on_empty' => $display_on_empty,
            'title' => $title,
        ]);
    }
}
