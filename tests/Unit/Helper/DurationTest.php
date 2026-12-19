<?php

namespace App\Tests\Unit\Helper;

use App\Helper\Duration;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
class DurationTest extends TestCase
{
    /**
     * @dataProvider durations
     */
    public function testMinutesAreWrittenAsHoursAndMinutes(int $minutes, string $expected): void
    {
        $this->assertSame($expected, Duration::fromMinutes($minutes));
    }

    public function durations(): array
    {
        return [
            'nothing' => [0, '0h00'],
            'less than an hour' => [5, '0h05'],
            'whole hours' => [180, '3h00'],
            'hours and minutes' => [195, '3h15'],
            'more than a day' => [1500, '25h00'],
            'a debt' => [-90, '-1h30'],
            'a debt under an hour' => [-5, '-0h05'],
        ];
    }
}
