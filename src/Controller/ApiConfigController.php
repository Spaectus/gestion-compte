<?php

namespace App\Controller;

use App\Service\MembershipService;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The settings of the cooperative that a tool needs to read the time
 * counters like the application does.
 *
 * Called with the OAuth bearer token of any user. See AbstractApiController
 * for the format of the answers.
 */
#[Route(path: 'api/v1')]
class ApiConfigController extends AbstractApiController
{
    /**
     * How the cycles work and what is due by cycle.
     *
     * - cycleType: "abcd" (cycles of four weeks aligned on the weeks A to D,
     *   the same for everybody) or another value (the cycle of a membership
     *   starts at its first shift date)
     * - cycleDays: the number of days of a cycle
     * - dueDurationByCycle: the minutes due by cycle
     * - minShiftDuration: the minutes of the shortest shift
     *
     * @Security("is_granted('ROLE_USER') and is_granted('ROLE_API_CONFIG_READ')")
     */
    #[Route(path: '/config/cycle', name: 'api_v1_config_cycle', methods: ['GET'])]
    public function cycleAction(MembershipService $membershipService): JsonResponse
    {
        return new JsonResponse([
            'cycleType' => (string) $this->getParameter('cycle_type'),
            'cycleDays' => $membershipService->getCycleDurationInDays(),
            'dueDurationByCycle' => (int) $this->getParameter('due_duration_by_cycle'),
            'minShiftDuration' => (int) $this->getParameter('min_shift_duration'),
        ]);
    }
}
