<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

class MaintenanceController extends Controller
{
    /**
     * Run an allow-listed maintenance command for cron callers holding the shared secret.
     */
    public function __invoke(Request $request, string $task): Response
    {
        $secret = (string) config('services.cron.secret');
        $provided = (string) $request->header('X-Cron-Secret');

        abort_if($secret === '' || ! hash_equals($secret, $provided), 404);

        Artisan::call(
            match ($task) {
                'schedule' => 'schedule:run',
                'migrate' => 'migrate',
                'seed' => 'db:seed',
                default => abort(404),
            },
            $task === 'schedule' ? [] : ['--force' => true],
        );

        return response(Artisan::output(), 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
