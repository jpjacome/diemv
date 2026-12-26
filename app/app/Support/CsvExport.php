<?php

namespace App\Support;

use App\Models\Fan;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV downloads for Excel in Spanish locale: ";" separator and a UTF-8 BOM so accents display correctly.
 */
class CsvExport
{
    /**
     * The community list, as filtered in the admin.
     *
     * @param  Builder<Fan>  $query
     */
    public static function fans(Builder $query): StreamedResponse
    {
        $rows = $query->clone()
            ->withCount('voiceMessages')
            ->reorder('created_at')
            ->lazy()
            ->map(fn (Fan $fan): array => [
                $fan->email,
                $fan->city_name,
                $fan->countryName(),
                $fan->voice_messages_count,
                $fan->consent_news_at ? 'Sí' : 'No',
                $fan->origin(),
                $fan->utm_medium,
                $fan->utm_campaign,
                $fan->created_at->timezone(Setting::TIMEZONE)->format('Y-m-d H:i'),
            ]);

        return self::download(
            'comunidad-diemv-'.today(Setting::TIMEZONE)->toDateString().'.csv',
            ['Correo', 'Ciudad', 'País', 'Audios', 'Acepta noticias', 'Origen', 'Medio', 'Campaña', 'Se sumó'],
            $rows,
        );
    }

    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, mixed>>  $rows
     */
    private static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');

            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
