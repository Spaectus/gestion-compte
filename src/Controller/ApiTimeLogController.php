<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Membership;
use App\Entity\TimeLog;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Read access to the time log of the members: what made their time counter
 * move (shifts validated, end of cycle, savings...).
 *
 * Called with an OAuth bearer token (api firewall) of a user allowed to view
 * the users. See AbstractApiController for the format of the answers.
 */
#[Route(path: 'api/v1')]
class ApiTimeLogController extends AbstractApiController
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
     * The time log of a membership, oldest first.
     *
     * The membership is designated by its member number (the one on the
     * card), not by its internal id.
     *
     * Query: from, to (optional; "from" included, "to" excluded, a date alone
     * means the whole day, "to" included), type (optional; one or more types,
     * separated by commas), page and limit.
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_TIME_LOGS_READ')")
     */
    #[Route(path: '/memberships/{memberNumber}/time-logs', name: 'api_v1_membership_time_logs', methods: ['GET'], requirements: ['memberNumber' => '\d{1,10}'])]
    public function listAction(Request $request, int $memberNumber): JsonResponse
    {
        $membership = $this->entityManager->getRepository(Membership::class)->findOneBy(['member_number' => $memberNumber]);
        if (!$membership) {
            return $this->error(404, 'membership_not_found', 'No membership with this member number.');
        }

        $query = $request->query;

        $from = null;
        $to = null;
        if ($query->has('from')) {
            $from = $this->parseDate($query->get('from'), false);
        }
        if ($query->has('to')) {
            $to = $this->parseDate($query->get('to'), true);
        }
        if (($query->has('from') && null === $from) || ($query->has('to') && null === $to)) {
            return $this->error(400, 'invalid_period', 'The "from" and "to" parameters must be an ISO 8601 date or date-time.');
        }
        if (null !== $from && null !== $to && $from >= $to) {
            return $this->error(400, 'invalid_period', 'The "from" date must be before the "to" date.');
        }

        $types = $this->readTypes($query->get('type'));
        $pagination = $this->readPage($query);
        if (null === $types || null === $pagination) {
            return $this->error(400, 'invalid_parameter', sprintf('"type" must be integers separated by commas, "page" and "limit" positive integers ("limit" up to %d).', self::MAX_LIMIT));
        }
        [$page, $limit] = $pagination;

        $timeLogs = $this->entityManager->getRepository(TimeLog::class)->findOfMembershipPaginated(
            $membership,
            $from,
            $to,
            $types,
            $limit,
            ($page - 1) * $limit
        );

        $items = [];
        foreach ($timeLogs as $timeLog) {
            $items[] = $this->normalize($timeLog);
        }

        return $this->paginated($items, $page, $limit, count($timeLogs));
    }

    /**
     * @return array<string, mixed>
     */
    private function normalize(TimeLog $timeLog): array
    {
        $shift = $timeLog->getShift();

        return [
            'id' => $timeLog->getId(),
            'createdAt' => $timeLog->getCreatedAt()->format(\DateTime::ATOM),
            'time' => $timeLog->getTime(),
            'type' => $timeLog->getType(),
            'description' => $timeLog->getDescription(),
            'shiftId' => $shift ? $shift->getId() : null,
        ];
    }

    /**
     * @param mixed $value
     *
     * @return null|int[] the types asked for (none: all of them); null when the value is not a list of integers
     */
    private function readTypes($value): ?array
    {
        if (null === $value || '' === $value) {
            return [];
        }
        if (!is_string($value) || !preg_match('/^\d+(,\d+)*$/', $value)) {
            return null;
        }

        return array_values(array_unique(array_map('intval', explode(',', $value))));
    }
}
