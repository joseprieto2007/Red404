<?php

use Illuminate\Support\Facades\Storage;

test('the setup command runs migrations and seeds the system', function () {
    Storage::fake('local');

    $this->artisan('system:setup')->assertSuccessful();

    $this->assertDatabaseHas('badges', ['name' => 'La chispa inicial', 'rule_value' => 10]);
    $this->assertDatabaseHas('badges', ['name' => 'Tejedor de ideas', 'rule_value' => 50]);
    $this->assertDatabaseHas('badges', ['name' => 'Faro de la comunidad', 'rule_value' => 100]);
});
