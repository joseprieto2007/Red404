<?php

use App\Models\User;

test('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSeeText('Bienvenido a Red404')
        ->assertDontSee('class="site-header"', escape: false);
});

test('greets the signed-in user by name on the home screen', function () {
    $user = User::factory()->create(['name' => 'Alejandra Rivera']);

    $this->actingAs($user)->get(route('home'))
        ->assertOk()
        ->assertSeeText('¡Bienvenido de regreso, Alejandra Rivera!')
        ->assertDontSee('class="site-header"', escape: false);
});

test('other screens keep the site header', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('class="site-header"', escape: false);
});

test('unknown routes show the branded page with a link home', function () {
    $this->get('/pagina-inexistente-red404')
        ->assertNotFound()
        ->assertSeeText('Página no encontrada')
        ->assertSeeText('Volver al inicio')
        ->assertSee('href="'.route('home').'"', escape: false);
});
