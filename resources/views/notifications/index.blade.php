<x-layout title="Notificaciones">
    <section class="reading">
        <h1>Notificaciones</h1>
        <div class="paginated-list-state">
            <div class="paginated-list-skeleton" aria-hidden="true">
                @for($skeletonIndex = 0; $skeletonIndex < 6; $skeletonIndex++)
                    <div class="paginated-skeleton-row"><span class="skeleton-block skeleton-line"></span><span class="skeleton-block skeleton-title"></span><span class="skeleton-block skeleton-meta-line"></span></div>
                @endfor
            </div>
            <div class="paginated-list-content">
                <div data-bulk-scope>
                    <x-bulk-action-bar :action="route('notifications.bulk-read')" submit-label="Marcar seleccionadas como leídas" />
                    <div class="table-region" tabindex="0" role="region" aria-label="Notificaciones">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col"><input type="checkbox" data-bulk-select-all aria-label="Seleccionar todas las notificaciones visibles"></th>
                                    <th scope="col">Notificación</th><th scope="col">Fecha (UTC)</th><th scope="col">Estado</th><th scope="col">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($notifications as $group)
                                    @php($item = $group['notification'])
                                    @php($isUnread = $group['unread'] > 0)
                                    <tr @class(['notification-table-row', 'is-unread' => $isUnread])>
                                        <td>
                                            @if($isUnread)
                                                <input type="checkbox" name="selected[]" value="{{ $item->id }}" data-bulk-item aria-label="Seleccionar notificación">
                                            @endif
                                        </td>
                                        <td>
                                            @if(isset($item->data['answer_id']))
                                                <a href="{{ route('answers.show', [$item->data['post_id'], $item->data['answer_id']]) }}{{ isset($item->data['comment_id']) ? '#comentarios' : '' }}">{{ $labels[$item->type] }}</a>
                                            @elseif(isset($item->data['post_id']))
                                                <a href="{{ route('posts.show', $item->data['post_id']) }}#comentarios">
                                                    @if($item->type === 'followed-post' && isset($item->data['post_title']))
                                                        <strong>{{ '@'.$item->data['post_author_username'] }}</strong> publicó
                                                        <strong>{{ $item->data['post_title'] }}</strong>
                                                    @elseif($item->type === 'like' && $group['count'] > 1)
                                                        A {{ $group['count'] }} personas les gustó tu publicación.
                                                    @else
                                                        {{ $labels[$item->type] }}
                                                    @endif
                                                </a>
                                            @else
                                                {{ $labels[$item->type] }}
                                            @endif
                                            @if(isset($item->data['reason']))<small class="notification-reason">{{ $item->data['reason'] }}</small>@endif
                                        </td>
                                        <td><time datetime="{{ $item->created_at?->toAtomString() }}">{{ $item->created_at?->format('d/m/Y H:i') }}</time></td>
                                        <td>@if($isUnread)<strong>Sin leer</strong>@else<span>Leída</span>@endif</td>
                                        <td>
                                            @if($isUnread)
                                                <form method="post" action="{{ route('notifications.read', $item->id) }}">
                                                    @csrf @method('PATCH')
                                                    <button class="notification-read-button icon-label" type="submit" aria-label="Marcar como leída">
                                                        <x-ui-icon name="mail" /> Marcar como leída
                                                    </button>
                                                </form>
                                            @else
                                                <span class="notification-read-state icon-label"><x-ui-icon name="mail" /> Leída</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="muted">No hay notificaciones.</td></tr>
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
