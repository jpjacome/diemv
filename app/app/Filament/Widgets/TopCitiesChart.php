<?php

namespace App\Filament\Widgets;

use App\Support\WorldStats;
use Filament\Widgets\ChartWidget;

/**
 * «¿A dónde nos vamos?» as the team sees it, whether or not the public ranking is on.
 */
class TopCitiesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Ciudades con más personas';

    protected ?string $maxHeight = '320px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $cities = app(WorldStats::class)->topCities(10);

        return [
            'datasets' => [
                [
                    'label' => 'Personas',
                    'data' => $cities->pluck('visits')->all(),
                    'backgroundColor' => '#bb3e18',
                    'borderRadius' => 4,
                    'borderSkipped' => 'start',
                    'maxBarThickness' => 18,
                ],
            ],
            'labels' => $cities->map(fn (array $city): string => "{$city['name']}, {$city['country']}")->all(),
        ];
    }

    protected function getOptions(): array
    {
        return self::horizontalBars();
    }

    /**
     * @return array<string, mixed>
     */
    public static function horizontalBars(): array
    {
        return [
            'indexAxis' => 'y',
            'locale' => 'es-EC',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'border' => ['display' => false]],
                'y' => ['grid' => ['display' => false]],
            ],
        ];
    }
}
