<?php

namespace App\Filament\Widgets;

use App\Models\SiteEvent;
use App\Models\Sponsor;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * «Reproducciones» and «tickets» from the funnel: what people did on the page in the last 30 days.
 */
class PlaysAndClicks extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Últimos 30 días';

    protected ?string $pollingInterval = '120s';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $since = now()->subDays(30);
        $events = fn (string $type): Builder => SiteEvent::query()->where('type', $type)->where('created_at', '>=', $since);
        $clicks = $events(SiteEvent::CLICK)->selectRaw('subject, count(*) as total')->groupBy('subject')->pluck('total', 'subject');
        $count = fn (array $subjects): int => (int) collect($subjects)->sum(fn (string $subject): int => (int) ($clicks[$subject] ?? 0));
        $describe = fn (array $subjects): string => collect($subjects)
            ->map(fn (string $subject): string => SiteEvent::CLICK_SUBJECTS[$subject].' '.number_format((int) ($clicks[$subject] ?? 0), 0, ',', '.'))
            ->join(' · ');

        $sponsor = Sponsor::current();
        $sponsorViews = $sponsor ? $events(SiteEvent::SPONSOR_VIEW)->where('sponsor_id', $sponsor->id)->count() : 0;
        $sponsorClicks = $sponsor ? $events(SiteEvent::SPONSOR_CLICK)->where('sponsor_id', $sponsor->id)->count() : 0;

        return [
            Stat::make('Mensajes escuchados', number_format($events(SiteEvent::PLAY)->count(), 0, ',', '.'))
                ->description(number_format($events(SiteEvent::SHARE)->count(), 0, ',', '.').' veces compartida la página'),
            Stat::make('Clics a la música', number_format($count(['spotify', 'youtube', 'song']), 0, ',', '.'))
                ->description($describe(['spotify', 'youtube', 'song'])),
            Stat::make('Clics a redes', number_format($count(['instagram', 'tiktok']), 0, ',', '.'))
                ->description($describe(['instagram', 'tiktok'])),
            Stat::make('Clics a entradas', number_format($count(['tickets']), 0, ',', '.')),
            Stat::make('Auspiciante', $sponsor?->name ?? 'Ninguno ahora')
                ->description($sponsor ? number_format($sponsorViews, 0, ',', '.').' lo vieron · '.number_format($sponsorClicks, 0, ',', '.').' clics' : 'Se agrega en «Auspiciantes»'),
        ];
    }
}
