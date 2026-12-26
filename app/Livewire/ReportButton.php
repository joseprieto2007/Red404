<?php

namespace App\Livewire;

use App\Actions\ModerateContent;
use App\Http\Controllers\ReportController;
use App\Models\Post;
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

    public bool $reported = false;

    public string $reason = '';

    public string $detail = '';

    public function mount(string $kind, int $target, ?bool $reported = null): void
    {
        $this->kind = $kind;
        $this->target = $target;
        $this->reported = $reported ?? (Auth::check() && DB::table('reports')
            ->where('reporter_id', Auth::id())
            ->where('target_type', $kind)
            ->where('target_id', $target)
            ->where('status', 'pending')
            ->exists());
    }

    public function submit(ModerateContent $content): void
    {
        $user = Auth::user();
        abort_unless($user?->mayParticipate('report'), 403, 'Tu cuenta no dispone de este permiso de participación.');
        abort_unless(in_array($this->kind, ModerateContent::TYPES, true), 404);

        $target = $content->target($this->kind, $this->target);
        abort_unless(! ($target instanceof Post && $target->author_id === $user->id), 403, 'No puedes reportar tu propia publicación.');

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

        $this->reported = true;
        $this->reset(['open', 'reason', 'detail']);
        $this->dispatch('toast', message: 'El reporte se envió para revisión.');
    }

    public function render(): View
    {
        $user = Auth::user();
        $canReport = $user?->mayParticipate('report') ?? false;
        $verificationRequired = $user !== null
            && ! $user->hasVerifiedEmail()
            && $user->disabled_at === null
            && ! $user->suspended_until?->isFuture();
        if ($canReport && $this->kind === 'post') {
            $canReport = (int) Post::query()->whereKey($this->target)->value('author_id') !== $user->id;
        }
        if ($verificationRequired && $this->kind === 'post') {
            $verificationRequired = (int) Post::query()->whereKey($this->target)->value('author_id') !== $user->id;
        }

        return view('livewire.report-button', [
            'reported' => $this->reported,
            'canReport' => $canReport,
            'verificationRequired' => $verificationRequired,
            'reasons' => ReportController::REASONS,
        ]);
    }
}
