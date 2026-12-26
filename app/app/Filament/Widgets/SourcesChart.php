<?php

namespace App\Filament\Widgets;

use App\Models\Fan;
use Filament\Widgets\ChartWidget;

/**
 * Where people came from: the campaign source (?utm_source=tiktok), else the referring site, else «Directo».
 */
class SourcesChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'De dónde llegan';

    protected ?string $description = 'Usa enlaces con ?utm_source=tiktok (o instagram…) para verlos separados.';

    protected ?string $maxHeight = '320px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $sources = Fan::query()
            ->selectRaw("COALESCE(NULLIF(utm_source, ''), NULLIF(referrer_host, ''), 'Directo') as origin, count(*) as total")
            ->groupBy('origin')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'origin');

        return [
            'datasets' => [
                [
                    'label' => 'Personas',
                    'data' => $sources->values()->map(fn ($total): int => (int) $total)->all(),
                    'backgroundColor' => '#bb3e18',
                    'borderRadius' => 4,
                    'borderSkipped' => 'start',
                    'maxBarThickness' => 18,
                ],
            ],
            'labels' => $sources->keys()->all(),
        ];
    }

    protected function getOptions(): array
    {
        return TopCitiesChart::horizontalBars();
    }
}
