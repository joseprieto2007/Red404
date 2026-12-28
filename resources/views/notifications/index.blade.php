<x-layout title="Notificaciones">
    <section class="reading" data-notifications-page data-read-all-url="{{ route('notifications.read-all') }}">
        <h1>Notificaciones</h1>
        @if($unreadNotifications > 0)
            <p class="notice notification-read-notice" role="status">Las notificaciones nuevas quedarán marcadas como leídas al salir de esta página.</p>
        @endif
        <div class="paginated-list-state">
            <div class="paginated-list-skeleton" aria-hidden="true">
                @for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)
                    <div class="paginated-skeleton-row"><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-meta-line"></span></div>
                @endfor
            </div>
            <div class="paginated-list-content">
                <div data-bulk-scope>
                    <div class="table-region" tabindex="0" role="region" aria-label="Notificaciones">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Notificación</th><th scope="col">Fecha (UTC)</th><th scope="col">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($notifications as $group)
                                    @php($item = $group['notification'])
                                    @php($isUnread = $group['unread'])
                                    @php($commentAnchor = isset($item->data['comment_id']) ? '#comment-'.$item->data['comment_id'] : '')
                                    <tr @class(['notification-table-row', 'is-unread' => $isUnread])>
                                        <td>
                                            <div class="notification-message">
                                                @if($group['actor'])
                                                    <span class="notification-actor"><x-author :user="$group['actor']" /></span>
                                                @endif
                                                @if($item->type === 'badge-level')
                                                    <span>{{ $labels[$item->type] }}</span>
                                                    @if(isset($item->data['family_name'], $item->data['badge_name']))
                                                        <strong>{{ $item->data['family_name'] }} · {{ $item->data['badge_name'] }}</strong>
                                                    @endif
                                                @elseif(isset($item->data['answer_id']))
                                                    <span>comentó en</span>
                                                    <a href="{{ route('posts.show', $item->data['post_id']).$commentAnchor }}">{{ $item->data['post_title'] ?? $postTitles[$item->data['post_id']] ?? $labels[$item->type] }}</a>
                                                @elseif(isset($item->data['post_id']))
                                                    @if($item->type === 'followed-post' && isset($item->data['post_title']))
                                                        <span>publicó</span>
                                                        <a href="{{ route('posts.show', $item->data['post_id']) }}">{{ $item->data['post_title'] ?? $postTitles[$item->data['post_id']] }}</a>
                                                    @else
                                                        <span>comentó en</span>
                                                        <a href="{{ route('posts.show', $item->data['post_id']).$commentAnchor }}">{{ $item->data['post_title'] ?? $postTitles[$item->data['post_id']] ?? $labels[$item->type] }}</a>
                                                    @endif
                                                @else
                                                    <span>{{ $labels[$item->type] }}</span>
                                                @endif
                                            </div>
                                            @if(isset($item->data['reason']))<small class="notification-reason">{{ $item->data['reason'] }}</small>@endif
                                        </td>
                                        <td><time datetime="{{ $item->created_at?->toAtomString() }}">{{ $item->created_at?->format('d/m/Y H:i') }}</time></td>
                                        <td>@if($isUnread)<strong>Sin leer</strong>@else<span>Leída</span>@endif</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="muted">No hay notificaciones.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                {{ $notifications->links() }}
            </div>
        </div>
    </section>
</x-layout>
