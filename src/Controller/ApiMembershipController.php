<?php

namespace App\Controller;

use App\Entity\Membership;
use App\Repository\MembershipRepository;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Read access to the situation of the memberships, as figures: what the tools
 * of the cooperative need for statistics. No personal data (name, email,
 * phone, address) is given.
 *
 * Called with an OAuth bearer token (api firewall) of a user allowed to view
 * the users. See AbstractApiController for the format of the answers.
 *
 * @Route("api/v1")
 */
class ApiMembershipController extends AbstractApiController
{
    /**
     * The memberships, by member number.
     *
     * Query: status (active, the default: not withdrawn; withdrawn; frozen:
     * not withdrawn and frozen; all), page and limit.
     *
     * @Route("/memberships", name="api_v1_memberships", methods={"GET"})
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_MEMBERSHIPS_READ')")
     */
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
        $repository = $this->getDoctrine()->getRepository(Membership::class);

        $items = [];
        foreach ($repository->findSummariesByStatus($status, $limit, ($page - 1) * $limit) as $row) {
            $items[] = $this->normalize($row);
        }

        return $this->paginated($items, $page, $limit, $repository->countByStatus($status));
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
