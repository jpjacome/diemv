<?php
// php cities.php <app dir> <out dir>: the city search data for the static copy
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$names = collect(App\Support\Countries::all())->map(fn ($c) => $c['name']);
$rows = App\Models\City::query()->orderByDesc('population')->get(['id', 'name', 'country_code', 'lat', 'lng', 'search'])
    ->map(fn ($c) => [$c->id, $c->name, $c->country_code, round($c->lat, 3), round($c->lng, 3), $c->search]);
$countries = collect(App\Support\Countries::all())->map(fn ($c) => [$c['iso2'], $c['name'], $c['lat'], $c['lng']])->values();
@mkdir($argv[2], 0777, true);
file_put_contents($argv[2].'/ciudades.json', json_encode(['names' => $names, 'cities' => $rows, 'countries' => $countries], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo count($rows)." cities, ".filesize($argv[2].'/ciudades.json')." bytes\n";
