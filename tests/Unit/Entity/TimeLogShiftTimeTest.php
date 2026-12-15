<?php

namespace App\Tests\Unit\Entity;

use App\Entity\TimeLog;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
class TimeLogShiftTimeTest extends TestCase
{
    public function testOnlyTheSavingsAreLeftOutOfTheShiftTime(): void
    {
        $this->assertFalse(TimeLog::isShiftTimeType(TimeLog::TYPE_SAVING));
        foreach ([TimeLog::TYPE_CUSTOM, TimeLog::TYPE_SHIFT_VALIDATED, TimeLog::TYPE_SHIFT_INVALIDATED, TimeLog::TYPE_CYCLE_END, TimeLog::TYPE_CYCLE_END_SAVING] as $type) {
            $this->assertTrue(TimeLog::isShiftTimeType($type), 'type ' . $type);
        }
    }

    public function testTheDqlConditionIsTheSameRule(): void
    {
        $this->assertSame('tl.type <> ' . TimeLog::TYPE_SAVING, TimeLog::SHIFT_TIME_DQL_CONDITION);
    }
}
