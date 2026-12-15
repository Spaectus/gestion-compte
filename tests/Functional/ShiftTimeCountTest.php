<?php

namespace App\Tests\Functional;

use App\Entity\Membership;
use App\Entity\TimeLog;
use App\Tests\Support\Builder\MembershipBuilder;

/**
 * The counter of a membership is computed in two forms: in PHP
 * (Membership::getShiftTimeCount(), used by the pages) and in the database
 * (the summaries of the API). They must give the same figure, for every type
 * of time log.
 *
 * @internal
 */
class ShiftTimeCountTest extends FunctionalTestCase
{
    public function testTheDatabaseCountsTheSameLogsAsTheEntity(): void
    {
        $client = static::createClient();
        $membership = static::persist(MembershipBuilder::aMembership()->withMemberNumber(7001)->build());

        // one log of each type, with a distinct time so that no type can hide another
        $time = 1;
        foreach ((new \ReflectionClass(TimeLog::class))->getConstants() as $name => $type) {
            if (0 !== strpos($name, 'TYPE_')) {
                continue;
            }
            $this->aTimeLog($membership, $type, $time);
            $time *= 2;
        }

        // read back from the database, as a page would
        $em = $client->getContainer()->get('doctrine')->getManager();
        $em->clear();
        $repository = $em->getRepository(Membership::class);
        $membership = $repository->findOneBy(['member_number' => 7001]);
        $summary = $repository->findSummaryByMemberNumber(7001);

        $this->assertNotSame(0, $membership->getShiftTimeCount());
        $this->assertSame($membership->getShiftTimeCount(), (int) $summary['shiftTimeCount']);
        $this->assertNotSame(
            $membership->getShiftTimeCount() + $membership->getSavingTimeCount(),
            $membership->getShiftTimeCount(),
            'The savings are in the test data, and left out of the counter'
        );
    }

    private function aTimeLog(Membership $membership, int $type, int $time): void
    {
        $timeLog = new TimeLog();
        $timeLog->setMembership($membership);
        $timeLog->setCreatedAt(new \DateTime('2026-01-01'));
        $timeLog->setTime($time);
        $timeLog->setType($type);
        static::persist($timeLog);
    }
}
