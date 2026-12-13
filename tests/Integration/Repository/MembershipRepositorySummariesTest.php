<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Membership;
use App\Entity\TimeLog;
use App\Repository\MembershipRepository;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\PersistsEntities;
use Doctrine\DBAL\Logging\DebugStack;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * MembershipRepository::findSummariesByStatus() and countByStatus(), the
 * queries behind the memberships API: the figures computed by the database,
 * and a single query for a page whatever the number of memberships.
 *
 * The database is not purged for the integration tests: the memberships of
 * the test have a distinctive range of member numbers, and the assertions
 * only look at those.
 *
 * @internal
 */
class MembershipRepositorySummariesTest extends KernelTestCase
{
    use PersistsEntities;

    public function testTheSummaryFiguresComeFromTheDatabase(): void
    {
        $membership = static::persist(MembershipBuilder::aMembership()->withMemberNumber(777001)->frozen()->withFirstShiftDate(new \DateTime('2030-05-02'))->build());
        $this->aTimeLog($membership, 180, TimeLog::TYPE_SHIFT_VALIDATED);
        $this->aTimeLog($membership, -60, TimeLog::TYPE_CYCLE_END);
        $this->aTimeLog($membership, 500, TimeLog::TYPE_SAVING);

        $row = $this->summaryOf(777001, MembershipRepository::STATUS_FROZEN);

        $this->assertSame(120, (int) $row['shiftTimeCount'], 'The time logs but the savings');
        $this->assertTrue((bool) $row['frozen']);
        $this->assertSame('2030-05-02', $row['firstShiftDate'], 'A date as a string: the rows are scalars');
        $this->assertSame(1, (int) $row['beneficiariesCount']);
        $this->assertNotNull($row['lastRegistrationDate']);
    }

    public function testTheStatusSelectsAndTheCountFollows(): void
    {
        static::persist(MembershipBuilder::aMembership()->withMemberNumber(777002)->build());
        static::persist(MembershipBuilder::aMembership()->withMemberNumber(777003)->withdrawn()->build());
        $repository = $this->repository();

        $this->assertNotNull($this->summaryOf(777002, MembershipRepository::STATUS_ACTIVE));
        $this->assertNull($this->summaryOf(777003, MembershipRepository::STATUS_ACTIVE));
        $this->assertNotNull($this->summaryOf(777003, MembershipRepository::STATUS_WITHDRAWN));
        $this->assertNull($this->summaryOf(777002, MembershipRepository::STATUS_WITHDRAWN));
        $this->assertSame(
            $repository->countByStatus(MembershipRepository::STATUS_ALL),
            $repository->countByStatus(MembershipRepository::STATUS_ACTIVE) + $repository->countByStatus(MembershipRepository::STATUS_WITHDRAWN),
            'Every membership is withdrawn or not'
        );
    }

    public function testOneMembershipIsSummarizedByItsNumberAndAnUnknownOneIsNull(): void
    {
        $membership = static::persist(MembershipBuilder::aMembership()->withMemberNumber(777021)->build());
        $this->aTimeLog($membership, 90, TimeLog::TYPE_SHIFT_VALIDATED);
        $this->aTimeLog($membership, 500, TimeLog::TYPE_SAVING);

        $row = $this->repository()->findSummaryByMemberNumber(777021);

        $this->assertSame(777021, (int) $row['memberNumber']);
        $this->assertSame(90, (int) $row['shiftTimeCount'], 'Same figure as in the list: no savings');
        $this->assertNull($this->repository()->findSummaryByMemberNumber(777999));
    }

    public function testAPageCostsASingleQueryWhateverItsSize(): void
    {
        foreach ([777011, 777012, 777013] as $number) {
            $membership = static::persist(MembershipBuilder::aMembership()->withMemberNumber($number)->build());
            $this->aTimeLog($membership, 60, TimeLog::TYPE_SHIFT_VALIDATED);
        }
        $em = static::entityManager();
        $em->clear();
        $queries = new DebugStack();
        $em->getConnection()->getConfiguration()->setSQLLogger($queries);

        $rows = $this->repository()->findSummariesByStatus(MembershipRepository::STATUS_ALL, 50);
        $em->getConnection()->getConfiguration()->setSQLLogger(null);

        $this->assertGreaterThanOrEqual(3, count($rows));
        $this->assertCount(1, $queries->queries, 'Time, registration and beneficiaries are computed in the same query');
    }

    private function repository(): MembershipRepository
    {
        return static::entityManager()->getRepository(Membership::class);
    }

    /**
     * The summary of a membership among the first 5000 with this status, or
     * null when it is not one of them.
     *
     * @return null|array<string, mixed>
     */
    private function summaryOf(int $memberNumber, string $status): ?array
    {
        foreach ($this->repository()->findSummariesByStatus($status, 5000) as $row) {
            if ($memberNumber === (int) $row['memberNumber']) {
                return $row;
            }
        }

        return null;
    }

    private function aTimeLog(Membership $membership, int $time, int $type): TimeLog
    {
        $timeLog = new TimeLog();
        $timeLog->setMembership($membership);
        $timeLog->setTime($time);
        $timeLog->setType($type);
        $timeLog->setDescription('test');

        return static::persist($timeLog);
    }
}
