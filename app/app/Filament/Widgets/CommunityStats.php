<?php

namespace App\Filament\Widgets;

use App\Enums\VoiceMessageStatus;
use App\Filament\Resources\Fans\FanResource;
use App\Filament\Resources\VoiceMessages\VoiceMessageResource;
use App\Filament\Widgets\Concerns\CountsPerDay;
use App\Models\Fan;
use App\Models\Setting;
use App\Models\SiteEvent;
use App\Models\VoiceMessage;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The headline numbers: people, audios waiting, countries, visits today.
 */
class CommunityStats extends StatsOverviewWidget
{
    use CountsPerDay;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $todayStart = now(Setting::TIMEZONE)->startOfDay()->utc();

        $fans = Fan::count();
        $fansToday = Fan::where('created_at', '>=', $todayStart)->count();
        $pending = VoiceMessage::where('status', VoiceMessageStatus::Pending)->count();
        $approved = VoiceMessage::where('status', VoiceMessageStatus::Approved)->count();
        $countries = Fan::distinct()->count('country_code');
        $cities = Fan::whereNotNull('city_name')->distinct()->count('city_name');
        $visitsToday = SiteEvent::where('type', SiteEvent::VISIT)->where('created_at', '>=', $todayStart)->count();
        $playsToday = SiteEvent::where('type', SiteEvent::PLAY)->where('created_at', '>=', $todayStart)->count();

        return [
            Stat::make('Personas', number_format($fans, 0, ',', '.'))
                ->description($fansToday > 0 ? "+{$fansToday} hoy" : 'Nadie nuevo hoy todavía')
                ->color($fansToday > 0 ? 'success' : 'gray')
                ->chart(array_values(self::countsPerDay(Fan::query(), 14)))
                ->url(FanResource::getUrl()),
            Stat::make('Audios por revisar', $pending)
                ->description($pending > 0 ? 'Escuchar y aprobar' : "Todo al día · {$approved} aprobados")
                ->color($pending > 0 ? 'warning' : 'gray')
                ->chart(array_values(self::countsPerDay(VoiceMessage::query(), 14)))
                ->url(VoiceMessageResource::getUrl('index', ['tab' => 'pending'])),
            Stat::make('Países', $countries)
                ->description(number_format($cities, 0, ',', '.').' ciudades'),
            Stat::make('Visitas hoy', number_format($visitsToday, 0, ',', '.'))
                ->description($playsToday === 1 ? '1 audio escuchado' : "{$playsToday} audios escuchados")
                ->chart(array_values(self::countsPerDay(SiteEvent::where('type', SiteEvent::VISIT), 14))),
        ];
    }
}
