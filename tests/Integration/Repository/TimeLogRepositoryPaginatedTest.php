<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Membership;
use App\Entity\TimeLog;
use App\Repository\TimeLogRepository;
use App\Tests\Support\Builder\MembershipBuilder;
use App\Tests\Support\Builder\ShiftBuilder;
use App\Tests\Support\PersistsEntities;
use Doctrine\DBAL\Logging\DebugStack;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * TimeLogRepository::findOfMembershipPaginated(), the query behind the time
 * log API: the order, the filters, the total of a cut page, and that reading
 * the logs does not cost a query per log.
 *
 * The logs are dated in a distant year, so that those of the fixtures never
 * fall in the periods asked for.
 *
 * @internal
 */
class TimeLogRepositoryPaginatedTest extends KernelTestCase
{
    use PersistsEntities;

    public function testTheLogsOfTheMembershipComeOldestFirstThenById(): void
    {
        $membership = $this->aMembership();
        $late = $this->aTimeLog($membership, '2031-03-12 08:00');
        $early = $this->aTimeLog($membership, '2031-03-10 08:00');
        $sameTimeA = $this->aTimeLog($membership, '2031-03-11 08:00');
        $sameTimeB = $this->aTimeLog($membership, '2031-03-11 08:00');
        $this->aTimeLog($this->aMembership(), '2031-03-11 08:00'); // another membership

        $logs = $this->find($membership, '2031-03-01', '2031-04-01');

        $this->assertSame($this->ids($early, $sameTimeA, $sameTimeB, $late), $this->ids(...$logs));
    }

    public function testTheBoundsOfThePeriodAndTheTypesNarrowTheSelection(): void
    {
        $membership = $this->aMembership();
        $before = $this->aTimeLog($membership, '2031-03-09 23:59', 1, TimeLog::TYPE_SHIFT_VALIDATED);
        $start = $this->aTimeLog($membership, '2031-03-10 00:00', 1, TimeLog::TYPE_SHIFT_VALIDATED);
        $other = $this->aTimeLog($membership, '2031-03-10 12:00', 1, TimeLog::TYPE_CYCLE_END);
        $end = $this->aTimeLog($membership, '2031-03-11 00:00', 1, TimeLog::TYPE_SHIFT_VALIDATED);

        $this->assertSame($this->ids($start, $other), $this->ids(...$this->find($membership, '2031-03-10', '2031-03-11')), '[from, to[');
        $this->assertSame($this->ids($start), $this->ids(...$this->find($membership, '2031-03-10', '2031-03-11', [TimeLog::TYPE_SHIFT_VALIDATED])));
        $this->assertSame($this->ids($before, $start, $other, $end), $this->ids(...$this->find($membership, null, null)), 'No bound: everything');
    }

    public function testTheTotalCountsTheWholeSelectionWhateverThePage(): void
    {
        $membership = $this->aMembership();
        $logs = [
            $this->aTimeLog($membership, '2031-03-10 08:00'),
            $this->aTimeLog($membership, '2031-03-10 09:00'),
            $this->aTimeLog($membership, '2031-03-10 10:00'),
        ];

        $page = static::entityManager()->getRepository(TimeLog::class)->findOfMembershipPaginated($membership, null, null, [], 2, 1);

        $this->assertCount(3, $page);
        $this->assertSame($this->ids($logs[1], $logs[2]), $this->ids(...$page));
    }

    /**
     * The API shows the id of the shift of each log: a reference that is not
     * loaded (the shift itself is not needed).
     */
    public function testReadingWhatTheApiShowsCostsASingleQuery(): void
    {
        $membership = $this->aMembership();
        foreach (['08:00', '09:00', '10:00'] as $time) {
            $shift = ShiftBuilder::aShift()->build();
            static::persist($shift->getJob(), $shift);
            $this->aTimeLog($membership, '2031-03-10 ' . $time, 180, TimeLog::TYPE_SHIFT_VALIDATED, 'Créneau validé', $shift);
        }
        $em = static::entityManager();
        $em->clear();
        $reloaded = $em->find(Membership::class, $membership->getId());
        $queries = new DebugStack();
        $em->getConnection()->getConfiguration()->setSQLLogger($queries);

        $ids = [];
        foreach ($this->find($reloaded, '2031-03-10', '2031-03-11') as $timeLog) {
            $ids[] = [$timeLog->getId(), $timeLog->getCreatedAt(), $timeLog->getTime(), $timeLog->getType(), $timeLog->getDescription(), $timeLog->getShift()->getId()];
        }
        $em->getConnection()->getConfiguration()->setSQLLogger(null);

        $this->assertCount(3, $ids);
        $this->assertCount(1, $queries->queries, 'One query for the page, not one per log');
    }

    /**
     * @param int[] $types
     *
     * @return TimeLog[]
     */
    private function find(Membership $membership, ?string $from, ?string $to, array $types = []): array
    {
        $page = static::entityManager()->getRepository(TimeLog::class)->findOfMembershipPaginated(
            $membership,
            null === $from ? null : new \DateTime($from),
            null === $to ? null : new \DateTime($to),
            $types
        );

        return iterator_to_array($page, false);
    }

    private function aMembership(): Membership
    {
        return static::persist(MembershipBuilder::aMembership()->build());
    }

    private function aTimeLog(Membership $membership, string $createdAt, int $time = 60, int $type = TimeLog::TYPE_CUSTOM, ?string $description = 'test', $shift = null): TimeLog
    {
        $timeLog = new TimeLog();
        $timeLog->setMembership($membership);
        $timeLog->setCreatedAt(new \DateTime($createdAt));
        $timeLog->setTime($time);
        $timeLog->setType($type);
        $timeLog->setDescription($description);
        $timeLog->setShift($shift);

        return static::persist($timeLog);
    }

    /**
     * @return int[]
     */
    private function ids(TimeLog ...$timeLogs): array
    {
        return array_map(function (TimeLog $timeLog) {
            return $timeLog->getId();
        }, $timeLogs);
    }
}
