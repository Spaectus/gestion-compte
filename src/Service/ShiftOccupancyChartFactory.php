<?php

namespace App\Service;

use App\Helper\Duration;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

/**
 * The charts of the shifts occupancy page, from the figures of
 * ShiftOccupancyService.
 */
class ShiftOccupancyChartFactory
{
    private const BAR_COLOR = '#80cbc4';
    private const BAR_BORDER_COLOR = '#00796b';

    /** @var ChartBuilderInterface */
    private $chartBuilder;

    public function __construct(ChartBuilderInterface $chartBuilder)
    {
        $this->chartBuilder = $chartBuilder;
    }

    /**
     * Occupancy rate of each week, one horizontal bar per week.
     *
     * @param list<array{monday: \DateTimeImmutable, first: \DateTimeImmutable, last: \DateTimeImmutable, days: int, places: int, free: int, rate: int}> $weeks
     */
    public function weeklyRates(array $weeks): Chart
    {
        $labels = [];
        foreach ($weeks as $week) {
            $labels[] = 7 === $week['days']
                ? sprintf('Semaine du %s', $week['monday']->format('d/m'))
                : sprintf('Du %s au %s (%d j)', $week['first']->format('d/m'), $week['last']->format('d/m'), $week['days']);
        }

        return $this->bars($labels, array_column($weeks, 'rate'), 'Taux d\'occupation (%)')
            ->setOptions([
                'indexAxis' => 'y',
                'responsive' => true,
                'maintainAspectRatio' => false,
                'scales' => [
                    'x' => ['min' => 0, 'max' => 100, 'title' => ['display' => true, 'text' => 'Taux d\'occupation (%)']],
                ],
                'plugins' => ['legend' => ['display' => false]],
            ])
        ;
    }

    /**
     * How many people hold how much shift time, one bar per duration.
     *
     * @param array<int, int> $buckets minutes of shift => number of people
     */
    public function distribution(array $buckets): Chart
    {
        $labels = array_map([Duration::class, 'fromMinutes'], array_keys($buckets));

        return $this->bars($labels, array_values($buckets), 'Nombre de personnes')
            ->setOptions([
                'responsive' => true,
                'maintainAspectRatio' => false,
                'scales' => [
                    'x' => ['title' => ['display' => true, 'text' => 'Temps de créneau sur la période']],
                    'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'title' => ['display' => true, 'text' => 'Nombre de personnes']],
                ],
                'plugins' => ['legend' => ['display' => false]],
            ])
        ;
    }

    /**
     * @param string[] $labels
     * @param int[]    $values
     */
    private function bars(array $labels, array $values, string $label): Chart
    {
        return $this->chartBuilder->createChart(Chart::TYPE_BAR)->setData([
            'labels' => $labels,
            'datasets' => [[
                'label' => $label,
                'data' => $values,
                'backgroundColor' => self::BAR_COLOR,
                'borderColor' => self::BAR_BORDER_COLOR,
                'borderWidth' => 1,
            ]],
        ]);
    }
}
