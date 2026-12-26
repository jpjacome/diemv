<?php

namespace App\Console\Commands;

use App\Models\City;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

#[Signature('diemv:import-cities {--file= : A local cities15000.txt or .zip, instead of downloading it}')]
#[Description('Load the GeoNames cities15000 list (every city over 15,000 people) for the city search')]
class ImportCities extends Command
{
    private const SOURCE = 'https://download.geonames.org/export/dump/cities15000.zip';

    /**
     * GeoNames names some big cities in English. These are the names a Spanish-speaking fan types and expects to see.
     * The GeoNames name stays searchable.
     *
     * @var array<string, string> "GeoNames name|country" => Spanish name
     */
    private const SPANISH_NAMES = [
        'Mexico City|MX' => 'Ciudad de México',
        'New York City|US' => 'Nueva York',
        'Philadelphia|US' => 'Filadelfia',
        'New Orleans|US' => 'Nueva Orleans',
        'Havana|CU' => 'La Habana',
        'London|GB' => 'Londres',
        'Edinburgh|GB' => 'Edimburgo',
        'Lisbon|PT' => 'Lisboa',
        'Rome|IT' => 'Roma',
        'Milan|IT' => 'Milán',
        'Turin|IT' => 'Turín',
        'Naples|IT' => 'Nápoles',
        'Florence|IT' => 'Florencia',
        'Venice|IT' => 'Venecia',
        'Munich|DE' => 'Múnich',
        'Cologne|DE' => 'Colonia',
        'Brussels|BE' => 'Bruselas',
        'Geneva|CH' => 'Ginebra',
        'Vienna|AT' => 'Viena',
        'Prague|CZ' => 'Praga',
        'Warsaw|PL' => 'Varsovia',
        'Stockholm|SE' => 'Estocolmo',
        'Copenhagen|DK' => 'Copenhague',
        'Athens|GR' => 'Atenas',
        'Moscow|RU' => 'Moscú',
        'Saint Petersburg|RU' => 'San Petersburgo',
        'Marseille|FR' => 'Marsella',
        'The Hague|NL' => 'La Haya',
        'Cairo|EG' => 'El Cairo',
        'Tokyo|JP' => 'Tokio',
        'Beijing|CN' => 'Pekín',
        'Seoul|KR' => 'Seúl',
    ];

    public function handle(): int
    {
        $path = $this->option('file') ?: $this->download();
        if ($path === null) {
            return self::FAILURE;
        }

        $lines = $this->lines($path);
        if ($lines === null) {
            $this->error("No se pudo leer {$path}.");

            return self::FAILURE;
        }

        $now = now()->toDateTimeString();
        $count = 0;
        foreach (array_chunk(iterator_to_array($lines, false), 500) as $chunk) {
            $rows = array_values(array_filter(array_map(fn (string $line) => $this->row($line, $now), $chunk)));
            DB::table('cities')->upsert($rows, ['geonames_id'], ['name', 'country_code', 'admin1', 'lat', 'lng', 'population', 'search', 'updated_at']);
            $count += count($rows);
        }

        $this->info("Ciudades cargadas: {$count}.");

        return self::SUCCESS;
    }

    private function download(): ?string
    {
        $path = 'geonames/cities15000.zip';
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $this->line('Descargando '.self::SOURCE.' …');
            $response = Http::timeout(120)->retry(2, 2000, throw: false)->get(self::SOURCE);
            if (! $response->successful()) {
                $this->error('No se pudo descargar la lista de ciudades (HTTP '.$response->status().').');

                return null;
            }
            $disk->put($path, $response->body());
        }

        return $disk->path($path);
    }

    /**
     * @return iterable<int, string>|null
     */
    private function lines(string $path): ?iterable
    {
        if (str_ends_with(strtolower($path), '.zip')) {
            $zip = new ZipArchive;
            if ($zip->open($path) !== true) {
                return null;
            }
            $text = $zip->getFromName('cities15000.txt');
            $zip->close();

            return $text === false ? null : $this->split($text);
        }

        $text = @file_get_contents($path);

        return $text === false ? null : $this->split($text);
    }

    /**
     * Lines of the file. Not preg_split('/\R/'): without /u it also splits on the byte 0x85, which sits inside
     * accented UTF-8 letters (Å, Ņ…), and cut thousands of lines in half.
     *
     * @return array<int, string>
     */
    private function split(string $text): array
    {
        return array_map(fn (string $line): string => rtrim($line, "\r"), explode("\n", trim($text)));
    }

    /**
     * One GeoNames line (tab-separated: id, name, asciiname, alternatenames, lat, lng, …, country, …, admin1, …, population)
     * as a cities row.
     *
     * @return array<string, mixed>|null
     */
    private function row(string $line, string $now): ?array
    {
        $f = explode("\t", $line);
        if (count($f) < 15 || ! is_numeric($f[0])) {
            return null;
        }

        $country = $f[8];
        $name = self::SPANISH_NAMES["{$f[1]}|{$country}"] ?? $f[1];

        // the search column: the shown name first (prefix matches rank first), then other Latin-script spellings
        $spellings = collect([$name, $f[1], $f[2], ...explode(',', $f[3])])
            ->filter(fn (string $s): bool => mb_strlen($s) >= 3 && preg_match('/^[\p{Latin}\s\'.\-]+$/u', $s) === 1)
            ->map(fn (string $s): string => City::fold($s))
            ->unique()
            ->take(40);

        return [
            'geonames_id' => (int) $f[0],
            'name' => $name,
            'country_code' => $country,
            'admin1' => $f[10] !== '' ? mb_substr($f[10], 0, 20) : null,
            'lat' => round((float) $f[4], 5),
            'lng' => round((float) $f[5], 5),
            'population' => (int) $f[14],
            'search' => mb_substr($spellings->implode(' | '), 0, 2000),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
