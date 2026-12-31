<?php

namespace App\Http\Controllers;

use App\Actions\ModerateContent;
use App\Actions\ModerationLog;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public const REASONS = [
        'spam' => 'Spam',
        'harassment' => 'Acoso',
        'inappropriate' => 'Contenido inapropiado',
        'off-topic' => 'Fuera de tema',
        'duplicate' => 'Duplicado',
        'dangerous' => 'Contenido peligroso',
        'other' => 'Otro motivo',
    ];

    public const STATUSES = ['pending' => 'Pendiente', 'resolved' => 'Resuelto', 'dismissed' => 'Desestimado'];

    public function store(Request $request, string $kind, int $target, ModerateContent $content): RedirectResponse
    {
        $record = $content->target($kind, $target);
        abort_unless(! ($record instanceof Post && $record->author_id === $request->user()->id), 403, 'No puedes reportar tu propia publicación.');
        $input = $request->validate([
            'reason' => ['required', Rule::in(array_keys(self::REASONS))],
            'detail' => ['nullable', 'string', 'max:2000'],
        ]);

        $created = DB::table('reports')->insertOrIgnore([
            'reporter_id' => $request->user()->id,
            'target_type' => $kind,
            'target_id' => $target,
            'reason' => $input['reason'],
            'detail' => $input['detail'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', $created ? 'El reporte se envió para revisión.' : 'Ya tienes un reporte pendiente sobre este contenido.');
    }

    public function review(Request $request, int $report, ModerationLog $log, ModerateContent $content): RedirectResponse
    {
        $input = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'dismissed'])],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);
        $actor = $request->user();

        DB::transaction(function () use ($input, $actor, $report, $log, $content): void {
            $queue = $content->reportsFor($actor)->where('reports.id', $report);
            abort_unless((clone $queue)->exists(), 404);
            $updated = $queue->where('status', 'pending')->update([
                'status' => $input['status'],
                'pending_slot' => null,
                'reviewer_id' => $actor->id,
                'resolution' => $input['resolution'],
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            if ($updated === 0) {
                throw ValidationException::withMessages(['status' => 'Este reporte ya no está pendiente de revisión.']);
            }
            $log->record($actor, 'report', $report, $input['status'], $input['resolution']);
        }, 3);

        return back()->with('status', 'Se registró la revisión.');
    }
}
