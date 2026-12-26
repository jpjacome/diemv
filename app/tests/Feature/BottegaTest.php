<?php

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Str;

it('sells by WhatsApp, with the product already in the message', function () {
    Setting::put(['whatsapp_number' => '099 999 9999']);
    Product::factory()->create(['name' => 'Camiseta', 'price' => 25.5]);
    Product::factory()->create(['name' => 'Escondido', 'is_published' => false]);

    $this->get(route('bottega'))
        ->assertOk()
        ->assertSee('Camiseta')
        ->assertSee('$25,50')
        ->assertSee('https://wa.me/593999999999?text='.rawurlencode('Hola, quiero comprar: Camiseta ($25,50)'), escape: false)
        ->assertSee('Compra ya')
        ->assertDontSee('Escondido');
});

it('leaves the button out until there is a number', function () {
    Product::factory()->create();

    $this->get(route('bottega'))->assertOk()->assertDontSee('Compra ya');
});

it('floats on the landing with its message, and stays out of the menu', function () {
    $html = $this->get(route('home'))
        ->assertSee('<a class="bag" id="bag" href="'.route('bottega').'"', escape: false)
        ->assertSee('Bottega by DIEM V está a pocos kilómetros de ti')
        ->getContent();

    expect(Str::between($html, '<nav class="nav', '</nav>'))->not->toContain('Bottega');
});
