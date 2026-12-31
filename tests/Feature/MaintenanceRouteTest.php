<?php

use Illuminate\Support\Facades\Mail;

test('the maintenance endpoint hides tasks outside the allow list', function () {
    config(['services.cron.secret' => 'cron-secret-value']);

    $this->get('/_cron/unknown', ['X-Cron-Secret' => 'cron-secret-value'])->assertNotFound();
});

test('the maintenance endpoint rejects callers without the shared secret', function () {
    config(['services.cron.secret' => 'cron-secret-value']);

    $this->get('/_cron/schedule')->assertNotFound();
    $this->get('/_cron/schedule', ['X-Cron-Secret' => 'wrong-secret'])->assertNotFound();
});

test('the maintenance endpoint stays closed when no secret is configured', function () {
    config(['services.cron.secret' => null]);

    $this->get('/_cron/schedule', ['X-Cron-Secret' => ''])->assertNotFound();
});

test('the maintenance endpoint runs the scheduler with the shared secret', function () {
    config(['services.cron.secret' => 'cron-secret-value']);

    $this->get('/_cron/schedule', ['X-Cron-Secret' => 'cron-secret-value'])
        ->assertOk()
        ->assertSee('INFO');
});

test('the maintenance endpoint runs migrations with the shared secret', function () {
    config(['services.cron.secret' => 'cron-secret-value']);

    $this->get('/_cron/migrate', ['X-Cron-Secret' => 'cron-secret-value'])->assertOk();
});

test('the maintenance endpoint seeds the database with the shared secret', function () {
    config(['services.cron.secret' => 'cron-secret-value']);

    $this->get('/_cron/seed', ['X-Cron-Secret' => 'cron-secret-value'])->assertOk();
});

test('the maintenance endpoint sends a test email with the shared secret', function () {
    Mail::fake();
    config(['services.cron.secret' => 'cron-secret-value']);

    $this->get('/_cron/mail-test', ['X-Cron-Secret' => 'cron-secret-value'])
        ->assertOk()
        ->assertSee('MAIL_OK');
});
