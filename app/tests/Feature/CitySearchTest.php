<?php

use App\Models\City;

it('finds cities without accents, starting matches first', function () {
    City::factory()->named('Guayaquil', 'EC', 2_700_000)->create();
    City::factory()->named('Bogotá', 'CO', 7_600_000)->create();
    City::factory()->named('San Guayabal', 'CO', 20_000)->create();

    $this->getJson(route('api.cities', ['q' => 'guaya']))
        ->assertOk()
        ->assertJsonPath('results.0.name', 'Guayaquil')
        ->assertJsonPath('results.0.sub', 'Ecuador')
        ->assertJsonPath('results.1.name', 'San Guayabal');

    $this->getJson(route('api.cities', ['q' => 'BOGOTA']))->assertJsonPath('results.0.name', 'Bogotá');
});

it('offers a whole country too', function () {
    $this->getJson(route('api.cities', ['q' => 'ecuad']))
        ->assertOk()
        ->assertJsonFragment(['type' => 'country', 'name' => 'Ecuador', 'iso2' => 'EC']);
});

it('waits for two letters', function () {
    City::factory()->named('Quito')->create();

    $this->getJson(route('api.cities', ['q' => 'q']))->assertExactJson(['results' => []]);
});
