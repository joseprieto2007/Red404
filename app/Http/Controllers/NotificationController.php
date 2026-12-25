<?php

namespace App\Http\Controllers;

use App\Actions\ForumNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private ForumNotifications $notifications) {}

    public function index(Request $request): View
    {
        $items = $this->notifications->visible($request->user())
            ->orderByDesc('created_at')
            ->get();
        $groups = $items
            ->groupBy(fn ($item): string => $item->type === 'like' && isset($item->data['post_id'])
                ? 'like:'.$item->data['post_id']
                : 'notification:'.$item->id)
            ->map(fn (Collection $group): array => [
                'notification' => $group->first(),
                'count' => $group->count(),
                'unread' => $group->whereNull('read_at')->count(),
            ])
            ->values();
        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $notifications = new LengthAwarePaginator(
            $groups->forPage($page, $perPage)->values(),
            $groups->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('notifications.index', [
            'notifications' => $notifications,
            'labels' => ForumNotifications::LABELS,
        ]);
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $record = $this->notifications->visible($request->user())->findOrFail($notification);
        $query = $this->notifications->visible($request->user())
            ->whereKey($record->id);
        if ($record->type === 'like' && isset($record->data['post_id'])) {
            $query = $this->notifications->visible($request->user())
                ->where('type', 'like')
                ->where('data->post_id', $record->data['post_id']);
        }
        $query->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'Notificación marcada como leída.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->notifications->visible($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'Notificaciones marcadas como leídas.');
    }

    public function readSelected(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'selected' => ['required', 'array', 'list', 'min:1'],
            'selected.*' => ['required', 'uuid'],
        ]);

        $this->notifications->visible($request->user())
            ->whereIn('id', $input['selected'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'Notificaciones seleccionadas marcadas como leídas.');
    }
}
