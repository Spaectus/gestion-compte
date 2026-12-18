<?php

namespace App\Controller;

use App\Entity\Beneficiary;
use App\Repository\BeneficiaryRepository;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Search of the beneficiaries, for the autocomplete of the tools. Gives only
 * the names and the member number. See AbstractApiController for the format
 * of the answers.
 *
 * @Route("api/v1")
 */
class ApiBeneficiaryController extends AbstractApiController
{
    private const MIN_SEARCH_LENGTH = 2;

    /**
     * The beneficiaries of the memberships that are not withdrawn who match
     * the "search" query: each word must begin the first name, the last name
     * or the member number.
     *
     * @Route("/beneficiaries", name="api_v1_beneficiaries", methods={"GET"})
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_BENEFICIARIES_READ')")
     */
    public function searchAction(Request $request): JsonResponse
    {
        $search = $request->query->get('search');
        if (!is_string($search) || mb_strlen(trim($search)) < self::MIN_SEARCH_LENGTH) {
            return $this->error(400, 'invalid_parameter', sprintf('The "search" parameter is required, with at least %d characters.', self::MIN_SEARCH_LENGTH));
        }

        $pagination = $this->readPage($request->query);
        if (null === $pagination) {
            return $this->error(400, 'invalid_parameter', sprintf('"page" and "limit" must be positive integers ("limit" up to %d).', self::MAX_LIMIT));
        }
        [$page, $limit] = $pagination;

        /** @var BeneficiaryRepository $repository */
        $repository = $this->getDoctrine()->getRepository(Beneficiary::class);
        $result = $repository->searchActivePaginated($search, $limit, ($page - 1) * $limit);

        $items = [];
        foreach ($result as $beneficiary) {
            $items[] = [
                'id' => $beneficiary->getId(),
                'firstname' => $beneficiary->getFirstname(),
                'lastname' => $beneficiary->getLastname(),
                'memberNumber' => (int) $beneficiary->getMembership()->getMemberNumber(), // a bigint column: a string for Doctrine
            ];
        }

        return $this->paginated($items, $page, $limit, count($result));
    }
}
