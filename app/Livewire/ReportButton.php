<?php

namespace App\Livewire;

use App\Actions\ModerateContent;
use App\Http\Controllers\ReportController;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ReportButton extends Component
{
    #[Locked]
    public string $kind;

    #[Locked]
    public int $target;

    public bool $open = false;

    public string $reason = '';

    public string $detail = '';

    public function mount(string $kind, int $target): void
    {
        $this->kind = $kind;
        $this->target = $target;
    }

    public function submit(ModerateContent $content): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('report'), 403, 'Tu cuenta no dispone de este permiso de participación.');
        abort_unless(in_array($this->kind, ModerateContent::TYPES, true), 404);

        $content->target($this->kind, $this->target);

        $validated = $this->validate([
            'reason' => ['required', Rule::in(array_keys(ReportController::REASONS))],
            'detail' => ['nullable', 'string', 'max:2000'],
        ]);

        $detail = $validated['detail'] ?? null;

        DB::table('reports')->insertOrIgnore([
            'reporter_id' => $user->id,
            'target_type' => $this->kind,
            'target_id' => $this->target,
            'reason' => $validated['reason'],
            'detail' => is_string($detail) && $detail !== '' ? $detail : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->reset(['open', 'reason', 'detail']);
    }

    public function render(): View
    {
        $user = Auth::user();
        $reported = $user !== null && DB::table('reports')
            ->where('reporter_id', $user->id)
            ->where('target_type', $this->kind)
            ->where('target_id', $this->target)
            ->where('status', 'pending')
            ->exists();

        return view('livewire.report-button', [
            'reported' => $reported,
            'canReport' => $user?->mayParticipate('report') ?? false,
            'reasons' => ReportController::REASONS,
        ]);
    }
}
