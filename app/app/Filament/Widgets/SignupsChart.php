<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\CountsPerDay;
use App\Models\Fan;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/**
 * New people per day, last 30 days. One series on one axis: audios get their own tile, at their own scale.
 */
class SignupsChart extends ChartWidget
{
    use CountsPerDay;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Personas nuevas por día';

    protected ?string $description = 'Últimos 30 días, hora de Quito';

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = '60s';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $perDay = self::countsPerDay(Fan::query(), 30);

        return [
            'datasets' => [
                [
                    'label' => 'Personas nuevas',
                    'data' => array_values($perDay),
                    'borderColor' => '#bb3e18',
                    'backgroundColor' => 'rgba(187, 62, 24, 0.08)',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.25,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'pointHitRadius' => 12,
                ],
            ],
            'labels' => collect(array_keys($perDay))
                ->map(fn (string $date): string => Carbon::parse($date)->translatedFormat('j M'))
                ->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'locale' => 'es-EC',
            'plugins' => ['legend' => ['display' => false]],
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'scales' => [
                'x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 8]],
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'border' => ['display' => false]],
            ],
        ];
    }
}
