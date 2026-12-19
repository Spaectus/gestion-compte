<?php

namespace App\Tests\Unit\Service;

use App\Service\ShiftOccupancyChartFactory;
use PHPUnit\Framework\TestCase;
use Symfony\UX\Chartjs\Builder\ChartBuilder;
use Symfony\UX\Chartjs\Model\Chart;

/**
 * @internal
 */
class ShiftOccupancyChartFactoryTest extends TestCase
{
    public function testTheWeeklyChartHasOneBarPerWeekOnAScaleOfAHundred(): void
    {
        $chart = $this->factory()->weeklyRates([
            $this->aWeek('2031-03-06', '2031-03-09', 4, 40),
            $this->aWeek('2031-03-10', '2031-03-16', 7, 75),
        ]);

        $this->assertSame(Chart::TYPE_BAR, $chart->getType());
        $this->assertSame(['Du 06/03 au 09/03 (4 j)', 'Semaine du 10/03'], $chart->getData()['labels']);
        $this->assertSame([40, 75], $chart->getData()['datasets'][0]['data']);
        $this->assertSame('y', $chart->getOptions()['indexAxis']);
        $this->assertSame(0, $chart->getOptions()['scales']['x']['min']);
        $this->assertSame(100, $chart->getOptions()['scales']['x']['max']);
    }

    public function testTheDistributionChartHasOneBarPerDuration(): void
    {
        $chart = $this->factory()->distribution([180 => 12, 195 => 1, 360 => 3]);

        $this->assertSame(Chart::TYPE_BAR, $chart->getType());
        $this->assertSame(['3h00', '3h15', '6h00'], $chart->getData()['labels']);
        $this->assertSame([12, 1, 3], $chart->getData()['datasets'][0]['data']);
        $this->assertTrue($chart->getOptions()['scales']['y']['beginAtZero']);
    }

    private function factory(): ShiftOccupancyChartFactory
    {
        return new ShiftOccupancyChartFactory(new ChartBuilder());
    }

    /**
     * @return array{monday: \DateTimeImmutable, first: \DateTimeImmutable, last: \DateTimeImmutable, days: int, places: int, free: int, rate: int}
     */
    private function aWeek(string $first, string $last, int $days, int $rate): array
    {
        $firstDay = new \DateTimeImmutable($first);

        return [
            'monday' => $firstDay->modify('monday this week'),
            'first' => $firstDay,
            'last' => new \DateTimeImmutable($last),
            'days' => $days,
            'places' => 100,
            'free' => 100 - $rate,
            'rate' => $rate,
        ];
    }
}
