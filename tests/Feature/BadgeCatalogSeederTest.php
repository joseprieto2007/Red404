<?php

use App\Models\Badge;
use App\Models\User;
use Database\Seeders\BadgeCatalogSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

test('the badge catalog seeder stores the current thresholds and badge images', function () {
    Storage::fake('local');

    $this->seed(BadgeCatalogSeeder::class);

    $this->assertDatabaseHas('badges', ['name' => 'Usuario Precursor', 'rule_type' => 'account_number', 'rule_value' => 20]);
    $this->assertDatabaseHas('badges', ['name' => 'La chispa inicial', 'rule_value' => 10]);
    $this->assertDatabaseHas('badges', ['name' => 'Tejedor de ideas', 'rule_value' => 50]);
    $this->assertDatabaseHas('badges', ['name' => 'Faro de la comunidad', 'rule_value' => 100]);

    Badge::query()
        ->whereIn('name', ['La chispa inicial', 'Tejedor de ideas', 'Faro de la comunidad'])
        ->get()
        ->each(function (Badge $badge): void {
            expect($badge->icon_path)->not->toBeNull()
                ->and(Storage::disk('local')->exists($badge->icon_path))->toBeTrue();
        });
});

test('the badge requirement migration and catalog seeder upgrade stale family thresholds', function () {
    Storage::fake('local');

    $this->seed(BadgeCatalogSeeder::class);

    DB::table('badges')->where('name', 'La chispa inicial')->update(['rule_value' => 3]);
    DB::table('badges')->where('name', 'Tejedor de ideas')->update(['rule_value' => 10]);
    DB::table('badges')->where('name', 'Faro de la comunidad')->update(['rule_value' => 25]);

    $migration = require database_path('migrations/2026_12_30_025703_update_badge_post_requirements_to_ten_fifty_hundred.php');
    $migration->up();

    $this->assertDatabaseHas('badges', ['name' => 'La chispa inicial', 'rule_value' => 10]);
    $this->assertDatabaseHas('badges', ['name' => 'Tejedor de ideas', 'rule_value' => 50]);
    $this->assertDatabaseHas('badges', ['name' => 'Faro de la comunidad', 'rule_value' => 100]);

    $this->seed(BadgeCatalogSeeder::class);

    $this->assertDatabaseHas('badges', ['name' => 'La chispa inicial', 'rule_value' => 10]);
    $this->assertDatabaseHas('badges', ['name' => 'Tejedor de ideas', 'rule_value' => 50]);
    $this->assertDatabaseHas('badges', ['name' => 'Faro de la comunidad', 'rule_value' => 100]);
});

test('the badge catalog seeder assigns the founding badge to the first twenty accounts', function () {
    Storage::fake('local');
    $users = User::factory()->count(21)->create();

    $this->seed(BadgeCatalogSeeder::class);

    $badge = Badge::query()->where('name', 'Usuario Precursor')->sole();

    expect(DB::table('badge_user')->where('badge_id', $badge->id)->count())->toBe(20)
        ->and(DB::table('badge_user')->where('badge_id', $badge->id)->where('user_id', $users[19]->id)->exists())->toBeTrue()
        ->and(DB::table('badge_user')->where('badge_id', $badge->id)->where('user_id', $users[20]->id)->exists())->toBeFalse();
});

test('the founding badge migration updates the existing assignment rule and reverses it', function () {
    $badge = Badge::factory()->create(['name' => 'Usuario Precursor', 'rule_type' => 'manual', 'rule_value' => null]);
    $migration = require database_path('migrations/2026_12_30_035428_update_usuario_precursor_assignment_rule.php');

    $migration->up();

    expect($badge->fresh()->rule_type)->toBe('account_number')
        ->and((int) $badge->fresh()->rule_value)->toBe(20);

    $migration->down();

    expect($badge->fresh()->rule_type)->toBe('manual')
        ->and($badge->fresh()->rule_value)->toBeNull();
});
