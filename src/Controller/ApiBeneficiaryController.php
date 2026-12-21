<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Beneficiary;
use App\Repository\BeneficiaryRepository;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Search of the beneficiaries, for the autocomplete of the tools (the names and
 * the member number only), and their contact details on request. See AbstractApiController for the format
 * of the answers.
 */
#[Route(path: 'api/v1')]
class ApiBeneficiaryController extends AbstractApiController
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    private const MIN_SEARCH_LENGTH = 2;
    private const MAX_CONTACT_IDS = 200;

    /**
     * The beneficiaries of the memberships that are not withdrawn who match
     * the "search" query: each word must begin the first name, the last name
     * or the member number.
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_BENEFICIARIES_READ')")
     */
    #[Route(path: '/beneficiaries', name: 'api_v1_beneficiaries', methods: ['GET'])]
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
        $repository = $this->entityManager->getRepository(Beneficiary::class);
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

    /**
     * The contact details (email, phone) of beneficiaries, given by id. The
     * tools that show them are expected to hide them until the user asks.
     * The unknown ids are left out.
     *
     * Query: ids, comma separated (at most MAX_CONTACT_IDS).
     *
     * @Security("is_granted('ROLE_USER_VIEWER') and is_granted('ROLE_API_BENEFICIARIES_READ')")
     */
    #[Route(path: '/beneficiaries/contacts', name: 'api_v1_beneficiaries_contacts', methods: ['GET'])]
    public function contactsAction(Request $request): JsonResponse
    {
        $raw = $request->query->get('ids');
        $ids = is_string($raw) && '' !== $raw ? explode(',', $raw) : [];
        if (0 === count($ids) || count($ids) > self::MAX_CONTACT_IDS || count($ids) !== count(preg_grep('/^\d{1,10}$/', $ids))) {
            return $this->error(400, 'invalid_parameter', sprintf('"ids" is required: between 1 and %d ids, comma separated.', self::MAX_CONTACT_IDS));
        }

        $items = [];
        $beneficiaries = $this->entityManager->getRepository(Beneficiary::class)->findBy(['id' => array_map('intval', $ids)], ['id' => 'ASC']);
        foreach ($beneficiaries as $beneficiary) {
            $items[] = [
                'id' => $beneficiary->getId(),
                'email' => $beneficiary->getEmail(),
                'phone' => $beneficiary->getPhone(),
            ];
        }

        return new JsonResponse(['items' => $items]);
    }
}
