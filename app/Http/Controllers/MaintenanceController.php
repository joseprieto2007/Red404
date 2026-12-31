<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Throwable;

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

        if ($task === 'mail-test') {
            return $this->sendTestMail();
        }

        try {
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
        } catch (Throwable $exception) {
            $details = Artisan::output().PHP_EOL.PHP_EOL.$this->describeException($exception);

            return response($details, 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }

    private function sendTestMail(): Response
    {
        try {
            $recipient = (string) config('mail.from.address');

            Mail::raw('Prueba de correo de Red404 desde Wasmer.', function (Message $message) use ($recipient): void {
                $message->to($recipient)->subject('Prueba SMTP Red404 (Wasmer)');
            });

            return response('MAIL_OK', 200)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        } catch (Throwable $exception) {
            return response($this->describeException($exception), 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }

    private function describeException(Throwable $exception): string
    {
        $description = $exception::class.': '.$exception->getMessage()
            .PHP_EOL.$exception->getFile().':'.$exception->getLine();

        $previous = $exception->getPrevious();
        while ($previous !== null) {
            $description .= PHP_EOL.PHP_EOL.'Caused by: '.$previous::class.': '.$previous->getMessage()
                .PHP_EOL.$previous->getFile().':'.$previous->getLine();
            $previous = $previous->getPrevious();
        }

        return $description;
    }
}
