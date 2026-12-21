<?php

namespace App\Controller;

use App\Entity\Membership;
use App\Entity\TimeLog;
use App\Repository\MembershipRepository;
use App\Service\MembershipService;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Read access to the situation of the memberships, as figures: what the tools
 * of the cooperative need for statistics. No personal data (name, email,
 * phone, address) is given.
 *
 * Called with an OAuth bearer token (api firewall) of a user allowed to view
 * the users. See AbstractApiController for the format of the answers.
 */
#[Route(path: 'api/v1')]
class ApiMembershipController extends AbstractApiController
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
     * The memberships, by member number.
     *
     * Query: status (active, the default: not withdrawn; withdrawn; frozen:
     * not withdrawn and frozen; all), page and limit.
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_MEMBERSHIPS_READ')")
     */
    #[Route(path: '/memberships', name: 'api_v1_memberships', methods: ['GET'])]
    public function listAction(Request $request): JsonResponse
    {
        $query = $request->query;

        $status = $query->get('status', MembershipRepository::STATUS_ACTIVE);
        $statuses = [
            MembershipRepository::STATUS_ACTIVE,
            MembershipRepository::STATUS_WITHDRAWN,
            MembershipRepository::STATUS_FROZEN,
            MembershipRepository::STATUS_ALL,
        ];
        if (!in_array($status, $statuses, true)) {
            return $this->error(400, 'invalid_parameter', 'The "status" parameter must be ' . implode(', ', $statuses) . '.');
        }

        $pagination = $this->readPage($query);
        if (null === $pagination) {
            return $this->error(400, 'invalid_parameter', sprintf('"page" and "limit" must be positive integers ("limit" up to %d).', self::MAX_LIMIT));
        }
        [$page, $limit] = $pagination;

        /** @var MembershipRepository $repository */
        $repository = $this->entityManager->getRepository(Membership::class);

        $items = [];
        foreach ($repository->findSummariesByStatus($status, $limit, ($page - 1) * $limit) as $row) {
            $items[] = $this->normalize($row);
        }

        return $this->paginated($items, $page, $limit, $repository->countByStatus($status));
    }

    /**
     * The time of the shifts of the memberships that take part in the cycles
     * (not withdrawn, with a first shift date), for the statistics of the
     * participation. Figures only, in minutes, of the shifts with a shifter:
     *  - previous: the previous cycle, "none" (the membership has no previous
     *    cycle yet), "frozen" (it was frozen, nothing is expected) or
     *    "counted" with the minutes of the shifts of that cycle;
     *  - current: the minutes of the shifts already over ("doneMinutes") and
     *    of those still to come ("plannedMinutes") in the current cycle.
     *
     * Query: page and limit.
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_MEMBERSHIPS_READ')")
     */
    #[Route(path: '/memberships/participation', name: 'api_v1_memberships_participation', methods: ['GET'])]
    public function participationAction(Request $request, MembershipService $membershipService): JsonResponse
    {
        $pagination = $this->readPage($request->query);
        if (null === $pagination) {
            return $this->error(400, 'invalid_parameter', sprintf('"page" and "limit" must be positive integers ("limit" up to %d).', self::MAX_LIMIT));
        }
        [$page, $limit] = $pagination;

        /** @var MembershipRepository $repository */
        $repository = $this->entityManager->getRepository(Membership::class);
        $memberships = $repository->findInCyclesPaginated($limit, ($page - 1) * $limit);

        $now = new \DateTime('now');
        $cycles = [];
        foreach ($memberships as $membership) {
            $cycles[$membership->getId()] = [
                'previousStart' => $membershipService->getStartOfCycle($membership, -1),
                'start' => $membershipService->getStartOfCycle($membership, 0),
                'end' => $membershipService->getEndOfCycle($membership, 0),
            ];
        }

        $shifts = [];
        $frozenLogs = [];
        if ([] !== $cycles) {
            $ids = array_keys($cycles);
            $from = min(array_column($cycles, 'previousStart'));
            $to = max(array_column($cycles, 'end'));

            /** @var EntityManagerInterface $em */
            $em = $this->entityManager;
            $shifts = $em->createQuery('SELECT IDENTITY(b.membership) AS membershipId, s.start AS start, s.end AS end FROM App\Entity\Shift s JOIN s.shifter b WHERE IDENTITY(b.membership) IN (:ids) AND s.end >= :from AND s.start <= :to')
                ->setParameter('ids', $ids)
                ->setParameter('from', $from)
                ->setParameter('to', $to)
                ->getScalarResult()
            ;
            $frozenLogs = $em->createQuery('SELECT IDENTITY(tl.membership) AS membershipId, tl.createdAt AS createdAt FROM App\Entity\TimeLog tl WHERE tl.type = :type AND IDENTITY(tl.membership) IN (:ids) AND tl.createdAt >= :from')
                ->setParameter('type', TimeLog::TYPE_CYCLE_END_FROZEN)
                ->setParameter('ids', $ids)
                ->setParameter('from', min(array_column($cycles, 'start')))
                ->getScalarResult()
            ;
        }

        $frozenAt = [];
        foreach ($frozenLogs as $log) {
            $frozenAt[(int) $log['membershipId']][] = new \DateTime($log['createdAt']);
        }
        $shiftsOf = [];
        foreach ($shifts as $shift) {
            $shiftsOf[(int) $shift['membershipId']][] = [new \DateTime($shift['start']), new \DateTime($shift['end'])];
        }

        $items = [];
        foreach ($memberships as $membership) {
            $id = $membership->getId();
            $bounds = $cycles[$id];
            $previousMinutes = 0;
            $done = 0;
            $planned = 0;
            foreach ($shiftsOf[$id] ?? [] as [$start, $end]) {
                $minutes = intdiv($end->getTimestamp() - $start->getTimestamp(), 60);
                if ($start >= $bounds['previousStart'] && $end < $bounds['start']) {
                    $previousMinutes += $minutes;
                } elseif ($start >= $bounds['start'] && $end <= $now) {
                    $done += $minutes;
                } elseif ($end > $now && $end <= $bounds['end']) {
                    $planned += $minutes;
                }
            }

            if ($membership->getFirstShiftDate() >= $bounds['start']) {
                $previous = ['state' => 'none', 'minutes' => 0];
            } elseif ($this->hasLogSince($frozenAt[$id] ?? [], $bounds['start'])) {
                $previous = ['state' => 'frozen', 'minutes' => 0];
            } else {
                $previous = ['state' => 'counted', 'minutes' => $previousMinutes];
            }

            $items[] = [
                'memberNumber' => (int) $membership->getMemberNumber(), // a bigint column: a string for Doctrine
                'frozen' => (bool) $membership->getFrozen(),
                'previous' => $previous,
                'current' => ['doneMinutes' => $done, 'plannedMinutes' => $planned],
            ];
        }

        return $this->paginated($items, $page, $limit, $repository->countInCycles());
    }

    /**
     * @param \DateTime[] $dates
     */
    private function hasLogSince(array $dates, \DateTime $since): bool
    {
        foreach ($dates as $date) {
            if ($date >= $since) {
                return true;
            }
        }

        return false;
    }

    /**
     * One membership: the figures of the list, its beneficiaries (names only)
     * and the bounds of its previous and current cycles.
     *
     * The cycles are null when they cannot be told: the cycles of a
     * membership that begin at its first shift date, before it has one.
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_MEMBERSHIPS_READ')")
     */
    #[Route(path: '/memberships/{memberNumber}', name: 'api_v1_membership', methods: ['GET'], requirements: ['memberNumber' => '\d{1,10}'])]
    public function showAction(int $memberNumber, MembershipService $membershipService): JsonResponse
    {
        /** @var MembershipRepository $repository */
        $repository = $this->entityManager->getRepository(Membership::class);
        $row = $repository->findSummaryByMemberNumber($memberNumber);

        /** @var null|Membership $membership */
        $membership = $repository->findOneBy(['member_number' => $memberNumber]);
        if (null === $row || null === $membership) {
            return $this->error(404, 'membership_not_found', 'No membership with this member number.');
        }

        $beneficiaries = [];
        foreach ($membership->getBeneficiariesWithMainInFirstPosition() as $beneficiary) {
            $beneficiaries[] = [
                'id' => $beneficiary->getId(),
                'firstname' => $beneficiary->getFirstname(),
                'lastname' => $beneficiary->getLastname(),
            ];
        }

        $cycles = null;
        if ('abcd' === $this->getParameter('cycle_type') || null !== $row['firstShiftDate']) {
            $bounds = function (int $offset) use ($membershipService, $membership): array {
                return [
                    'start' => $membershipService->getStartOfCycle($membership, $offset)->format(\DateTime::ATOM),
                    'end' => $membershipService->getEndOfCycle($membership, $offset)->format(\DateTime::ATOM),
                ];
            };
            $cycles = ['previous' => $bounds(-1), 'current' => $bounds(0)];
        }

        return new JsonResponse($this->normalize($row) + ['beneficiaries' => $beneficiaries, 'cycles' => $cycles, 'exemptions' => $this->exemptions($membership, $cycles)]);
    }

    /**
     * The shift exemptions of the membership that matter for the cycles: those
     * which end on or after the first day of the previous cycle (or today
     * when the cycles are not known). Only the dates: the reason is free text
     * that can be private.
     *
     * @param null|array{previous: array{start: string}} $cycles
     *
     * @return array<int, array{start: string, end: string}>
     */
    private function exemptions(Membership $membership, ?array $cycles): array
    {
        $since = new \DateTime($cycles['previous']['start'] ?? 'today');
        $since->setTime(0, 0);

        $exemptions = [];
        foreach ($membership->getMembershipShiftExemptions() as $exemption) {
            if ($exemption->getEnd() >= $since) {
                $exemptions[] = ['start' => $exemption->getStart()->format('Y-m-d'), 'end' => $exemption->getEnd()->format('Y-m-d')];
            }
        }
        usort($exemptions, function (array $a, array $b): int {
            return strcmp($a['start'], $b['start']);
        });

        return $exemptions;
    }

    /**
     * @param array<string, mixed> $row a row of MembershipRepository::findSummariesByStatus()
     *
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            'memberNumber' => (int) $row['memberNumber'], // a bigint column: a string for Doctrine
            'withdrawn' => (bool) $row['withdrawn'],
            'frozen' => (bool) $row['frozen'],
            'shiftTimeCount' => (int) $row['shiftTimeCount'],
            'firstShiftDate' => $row['firstShiftDate'] ? (new \DateTime($row['firstShiftDate']))->format('Y-m-d') : null,
            'lastRegistrationDate' => $row['lastRegistrationDate'] ? (new \DateTime($row['lastRegistrationDate']))->format(\DateTime::ATOM) : null,
            'beneficiariesCount' => (int) $row['beneficiariesCount'],
        ];
    }
}
